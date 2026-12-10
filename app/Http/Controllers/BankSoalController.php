<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBankSoalRequest;
use App\Jobs\ProsesBankSoalJob;
use App\Jobs\RegenerasiVarianJob;
use App\Models\BankSoal;
use App\Models\SoalVarian;
use App\Services\DemoModeService;
use App\Services\PaketAssemblerService;
use App\Services\PaketExportService;
use App\Services\PdfValidatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BankSoalController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $userId = $request->user()->id;

        $recentPackages = BankSoal::where('user_id', $userId)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (BankSoal $item) => $item->toFrontendArray());

        $totalPackages = BankSoal::where('user_id', $userId)->count();
        $activeCount = BankSoal::where('user_id', $userId)
            ->whereIn('status', [
                BankSoal::STATUS_QUEUED,
                BankSoal::STATUS_PROCESSING,
                BankSoal::STATUS_REVIEW_READY,
            ])
            ->count();
        $completedCount = BankSoal::where('user_id', $userId)
            ->where('status', BankSoal::STATUS_COMPLETED)
            ->count();

        return Inertia::render('Dashboard', [
            'recentPackages' => $recentPackages,
            'stats' => [
                'total' => $totalPackages,
                'active' => $activeCount,
                'completed' => $completedCount,
            ],
        ]);
    }

    public function index(Request $request): Response
    {
        $query = BankSoal::where('user_id', $request->user()->id);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('mata_pelajaran', 'like', "%{$search}%")
                    ->orWhere('nama_berkas', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        $sort = $request->input('sort', 'newest');
        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'title') {
            $query->orderBy('judul');
        } else {
            $query->latest();
        }

        $packages = $query
            ->paginate(10)
            ->withQueryString()
            ->through(fn (BankSoal $item) => $item->toFrontendArray());

        return Inertia::render('Packages/Index', [
            'packages' => $packages,
            'filters' => [
                'search' => (string) $request->input('search', ''),
                'status' => (string) $request->input('status', 'all'),
                'sort' => $sort,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Packages/Create');
    }

    public function store(StoreBankSoalRequest $request, PdfValidatorService $pdfValidator): RedirectResponse
    {
        $validated = $request->validated();
        $file = $request->file('pdf_file');

        $extracted = $pdfValidator->validateAndExtract($file);

        $storedPath = $file->store('bank-soal/' . $request->user()->id, 'local');

        $bankSoal = BankSoal::create([
            'user_id' => $request->user()->id,
            'judul' => $validated['title'],
            'mata_pelajaran' => !empty($validated['subject']) ? $validated['subject'] : null,
            'kurikulum' => !empty($validated['kurikulum']) ? $validated['kurikulum'] : 'Merdeka',
            'jumlah_versi' => (int) $validated['version_count'],
            'nama_berkas' => $file->getClientOriginalName(),
            'path_berkas' => $storedPath,
            'ukuran_berkas' => $file->getSize() ?? 0,
            'jumlah_soal' => $extracted['estimated_questions'],
            'teks_ekstrak' => $extracted['text'],
            'status' => BankSoal::STATUS_QUEUED,
        ]);

        ProsesBankSoalJob::dispatch($bankSoal->id);

        return redirect()->route('packages.show', $bankSoal);
    }

    public function show(Request $request, BankSoal $package): Response
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        $package->loadCount('soalVarian');

        return Inertia::render('Packages/Process', [
            'examPackage' => $package->toFrontendArray(),
        ]);
    }

    public function review(Request $request, BankSoal $package): Response
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        $questions = $package->soalVarian()
            ->with(['paket', 'soalSumber'])
            ->get()
            ->map(fn (SoalVarian $varian) => $varian->toFrontendArray());

        return Inertia::render('Packages/Review', [
            'examPackage' => $package->toFrontendArray(),
            'questions' => $questions,
        ]);
    }

    public function reviewQuestion(Request $request, BankSoal $package, SoalVarian $question): RedirectResponse
    {
        abort_if($package->user_id !== $request->user()->id, 403);
        abort_if($question->bank_soal_id !== $package->id, 404);

        $validated = $request->validate([
            'review_status' => ['required', 'string', 'in:approved,rejected,pending'],
        ]);

        $statusVarian = match ($validated['review_status']) {
            'approved' => SoalVarian::STATUS_DISETUJUI,
            'rejected' => SoalVarian::STATUS_DITOLAK,
            default => SoalVarian::STATUS_LOLOS,
        };

        $question->update([
            'keputusan_guru' => $validated['review_status'],
            'status' => $statusVarian,
        ]);

        // F7: Soal ditolak diganti satu kali regenerasi otomatis
        if ($validated['review_status'] === 'rejected' && !$question->sudah_diregenerasi) {
            RegenerasiVarianJob::dispatch($question->id);
        }

        return back();
    }

    public function approveAll(Request $request, BankSoal $package): RedirectResponse
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        $query = $package->soalVarian()
            ->where('status', '!=', SoalVarian::STATUS_GAGAL);

        if ($label = $request->input('package_label')) {
            $paketIds = $package->paket()
                ->where('kode', strtoupper((string) $label))
                ->pluck('id');
            $query->whereIn('paket_id', $paketIds);
        }

        $query->update([
            'keputusan_guru' => 'approved',
            'status' => SoalVarian::STATUS_DISETUJUI,
        ]);

        return back();
    }

    public function assemble(Request $request, BankSoal $package, PaketAssemblerService $assembler): RedirectResponse
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        $assembler->assemble($package);

        return back();
    }

    public function export(
        Request $request,
        BankSoal $package,
        string $paketKode,
        string $type,
        string $format,
        PaketExportService $exporter,
    ): HttpResponse {
        abort_if($package->user_id !== $request->user()->id, 403);
        abort_unless(in_array($type, ['soal', 'kunci', 'lembar_jawab'], true), 404);
        abort_unless(in_array($format, ['pdf', 'docx'], true), 404);

        if ($type === 'lembar_jawab' && $format !== 'pdf') {
            return response('Lembar jawab hanya tersedia dalam PDF agar bisa dikoreksi otomatis', 422);
        }

        return $exporter->export($package, $paketKode, $type, $format);
    }

    public function demo(Request $request, DemoModeService $demoService): RedirectResponse
    {
        $bankSoal = $demoService->replayDemo($request->user());

        return redirect()->route('packages.review', $bankSoal);
    }

    public function samplePdf(DemoModeService $demoService): HttpResponse
    {
        $path = $demoService->ensureSamplePdf();

        return Storage::disk('local')->download($path, 'contoh-ppkn-kelas-x.pdf');
    }

    public function cancel(Request $request, BankSoal $package): RedirectResponse
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        if (in_array($package->status, [BankSoal::STATUS_QUEUED, BankSoal::STATUS_PROCESSING], true)) {
            $package->update(['status' => BankSoal::STATUS_CANCELLED]);
        }

        return back();
    }

    public function destroy(Request $request, BankSoal $package): RedirectResponse
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        if ($package->path_berkas && Storage::disk('local')->exists($package->path_berkas)) {
            Storage::disk('local')->delete($package->path_berkas);
        }

        $package->delete();

        return redirect()->route('packages.index');
    }
}
