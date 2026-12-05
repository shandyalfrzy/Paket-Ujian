# PaketUjian — Phase 2 UI Redesign

This patch redesigns the existing authenticated application shell, guest/authentication shell, dashboard, and profile settings using the agreed Hybrid Glassmorphism direction (black/white with orange accent).

## Files included
- `resources/css/app.css`
- `resources/js/Layouts/AuthenticatedLayout.vue`
- `resources/js/Layouts/GuestLayout.vue`
- `resources/js/Pages/Dashboard.vue`
- `resources/js/Pages/Profile/Edit.vue`

## Apply
Copy the included paths into the same paths in the existing PaketUjian repository and allow overwriting those five files. Do not replace `package.json`, lockfiles, routes, controllers, migrations, or other backend files.

## Notes
- Existing Inertia routes, form submissions, validation, auth props, and profile form components are retained.
- No unimplemented upload/generation/review/download workflows are presented as working features.
- Existing auth screens (login, register, password reset/confirmation, email verification) inherit the redesigned GuestLayout and global form styles.
- Existing profile partials inherit the redesigned profile card and form styling.
- Production build was not run in this environment because this extracted source archive does not include `node_modules`.
