# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package
follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.10] - 2026-12-02

### Added
- Modules add their own fields to the New workspace form (extension point
  `platform.tenant.form`, a `'call'` given the form) and act on them inside
  the new workspace (`platform.tenant.created`, given the workspace and the
  validated data; may return a sentence for the message). A contribution
  that throws is logged and reported; the workspace is kept. Then
  `platform.tenant.created.central` runs the same way with no workspace
  selected, for the platform's own records. See the guide, "Tenants".

## [0.1.9] - 2026-12-02

### Added
- Menu and "New" entries take `'where'`: `any` (default), `workspace`
  (only inside a workspace) or `central` (only with none selected). A
  single install shows them all. Workspaces is central-only.

## [0.1.8] - 2026-12-02

### Added
- Plan `limits` (`Config\Platform::$plans[...]['limits']`) and
  `plan_limit()` to read them; the `staff` cap is enforced when people are
  added to a workspace, and shown on Staff.
- `StaffService::memberCount()` and `staffLimit()`.
- Plan `retired`: kept for its tenants, offered only to them in the
  workspace form; `deploy:check` warns about a retired default plan.

## [0.1.7] - 2026-12-02

### Added
- `Config\Platform::$primaryColor` (buttons and links) and `$accentColor`
  (focus and highlights), next to `$themeColor` (the sidebar).
- `$brand['favicon']` (SVG, PNG or ICO; falls back to the mark), with an
  apple-touch-icon for PNG.
- `brand_head()`: the favicon links and the colour overrides, used by both
  layouts. Brand files under public/ get a version in their URL, so a
  replaced logo shows at once.

## [0.1.6] - 2026-12-02

### Added
- Profile pictures. `Users\Libraries\Photos` keeps an upload (JPEG, PNG
  or WebP, up to 5 MB) cut square from the middle at 320 pixels in
  `writable/uploads/photos/<id>-<random>.jpg`, the name in a new
  `users.photo` column (migration; written directly, so not in
  `$userAllowedFields`). `GET photos/<name>` serves it to people signed in,
  cached for good. Everyone sets their own at **Your photo** (account
  menu, `account/photo`); Staff adds or removes it for people whose
  account it manages.
- `avatar($user, $size, $name)`: the photo or the initials, in the top
  bar, the staff list and page, and Recent activity (the audit log reads
  `photo` with the names).
- `deploy:check` warns when the gd or zip extension is off.

### Upgrading
- Run `php spark platform:migrate` and `php spark platform:publish`.

## [0.1.5] - 2026-12-02

The platform owner's side keeps to platform staff.

### Fixed
- Multi-tenant, no workspace selected: Staff gave every role, and a role
  given there holds in every workspace, so a "doctor" added on the platform
  side was a doctor in every workspace. There, only the super role and
  `$centralOnlyRoles` are offered and accepted now, and extra permissions
  only from the new `Config\Platform::$platformPermissions`. Taking a
  workspace role away there still works.
- The staff list (and every `DataTable`) failed with a table prefix
  (`DBPrefix`): counting reset the connection's table aliases, and a query
  run while the users query was being built did the same.

### Added
- Staff, no workspace selected: the platform's own staff by default, with a
  **Whose staff** filter (platform staff, workspace staff, everyone, no
  access anywhere, one workspace) and a Workspaces column. An account shows
  its workspaces and its roles in each.
- Workspace roles and permissions given platform-wide before this release
  are marked "every workspace", listed on the Staff page, and taken away
  with **Take away platform-wide access** on the account (roles inside
  workspaces stay), or `php spark users:platform-access --remove`.
  `deploy:check` warns while any are left.
- An existing account (from a workspace) added on the platform side gets
  the platform role, without a second account.
- `StaffService::atCentral()`, `platformRoles()`, `isPlatformPermission()`,
  `workspacesFor()`, `misplacedAccess()`, `removeMisplacedAccess()`.

### Upgrading
- List in `$platformPermissions` the permissions your own staff may be
  given one by one (e.g. `['platform.*', 'tenants.manage']`); none of a
  workspace's own permissions. Then run `php spark users:platform-access`.

## [0.1.4] - 2026-11-21

Easier to use, the same look.

### Added
- `Config\Platform::$centralOnlyRoles`: roles given platform-wide only (the
  platform owner's support staff). A workspace's Staff and Roles screens do
  not offer, list or accept them.
- A pager view, `Ephraitech\Platform\Views\pager\full` ("Showing 26–50 of
  512", previous and next, the pages around this one, the first and last).
  Use it as `default_full` in `app/Config/Pager.php`.
- Required fields: the label of every required control gets a red star, and
  a form with any says "Fields marked * are needed" above its buttons.
- `<form data-eos-filters method="get">`: choosing from a list shows the
  result straight away; on phones the filters fold behind a "Filters" button
  that says how many are on, and the search box stays.
- `.eos-mini-label` for the small labels above the fields of repeated rows;
  `.eos-panel-keep` keeps a panel's frame on phones.

### Changed
- Phones: list rows as compact cards, the status beside the title and the
  buttons together at the bottom; a panel holding such a list drops its own
  frame; page numbers three to a row; smaller page title and buttons.
- The clinic's name beside the collapse button no longer runs under it (and
  shows in full on hover); menu group headings are smaller.

### Fixed
- Pagination: "Next" and "Last" had a box inside their box.

## [0.1.3] - 2026-11-21

### Added
- `Tenancy::centralUrl($route, ...$params)`: a named route on the
  platform's own host (`app.baseURL`), whatever host the request came in on.

### Fixed
- Subdomain addresses (`Tenancy::urlFor()`) keep the port of `app.baseURL`,
  so development on `php spark serve` (:8080) stays on the same server.
- Someone in one workspace who opens a page on the platform's host is sent
  to that page on the workspace's subdomain (it was always its home page),
  so links in emails open what they point to.
- Leaving a workspace on its subdomain goes to the picker on the platform's
  host.

## [0.1.2] - 2026-11-21

### Added
- Extension points `layout.banners` (signed-in pages, above the flash
  messages) and `layout.auth.banners` (sign-in pages, above the form), for
  notices a module shows on every page. Covered by
  `tests/Feature/LayoutBannersTest.php`.

## [0.1.1] - 2026-11-20

### Fixed
- The "workspace unavailable" page (suspended workspace, trial over) called
  `auth()->loggedIn()`, which ci4-auth's `AuthManager` does not have, so
  it ended in a server error. It now asks the session guard
  (`auth()->session()->check()`), and a page request carrying a bearer
  token no longer changes what it shows. Covered by
  `tests/Feature/UnavailableWorkspaceTest.php`.

## [0.1.0] - 2026-11-15

First release, extracted from Ephraitech OS's Core and Users modules.

### Added
- Modules: `module.php` manifests (validated), discovery from built-ins,
  `modules/` and Composer packages (`extra.ephraitech-platform.modules`),
  install-level selection (`.disabled`, `platform.modulesOff`,
  `platform.modulesOnly`), `ModuleAutoloader`, `ModuleRegistry` with
  dependency order and dependents.
- The module gate (`service('moduleGate')`, `module_enabled()`): one answer
  per request/tenant for menus, routes, permissions, settings, dashboards,
  search, extensions and the API; pluggable resolvers (admin switches,
  manifest defaults, plans, per-tenant add-ons with expiry); requirement
  closure; caching.
- ci4-auth bridge: manifest permissions and grants via
  `Config/AuthPermissions` discovery; `ModulePermissionGate` for ci4-auth's
  permission gate.
- Tenancy: `platform_tenants`, `service('tenancy')` (`current`, `key`,
  `enter`, `runAs`, `create`, `update`, `tenantsFor`, `urlFor`),
  `TenantResolver` (domain, header, token, session), `TenantHosts`,
  `TenantScoped` models, `TenantColumn` for migrations, plans, statuses and
  trials, workspace picker, the platform owner's Workspaces screens.
- The `platform` global filter and the `module:` filter.
- Extension points (`extends`, `slot()`, `slot_items()`, `extension_data()`).
- API base controller, platform API (`context`, `modules`, `search`).
- Tenant-aware settings (tenant and global scope), sequences (MySQL,
  PostgreSQL, SQLite) and audit trail; global search; manifest-driven
  dashboards with landing providers.
- Users module on ci4-auth: people, roles (on `RoleManager`), workspace
  membership rules.
- Layouts, branded sign-in pages, responsive tables, `DataTable`.
- Commands: `make:module`, `platform:migrate`, `platform:publish`,
  `modules:list`, `modules:on`, `modules:off`, `modules:reset`,
  `tenants:create`, `tenants:update`, `tenants:list`, `deploy:check`.
- cPanel deploy kit.
