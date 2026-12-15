# Moodown shared preview contract

This package owns the data contract shared by the storefront and the admin
designers. The admin does not recreate storefront cards with a second set of
CSS. It sends the current draft through the preview bridge and the storefront
renders that draft with its production components.

## Preview routes

- `/__preview/home` renders `HomeCarousel`, `HomeFeatureGrid`, `HomeLatest`,
  `HomeMediaList`, and `HomeTextList` from the storefront.
- `/__preview/detail` renders the actual marketplace, article, gallery, or
  serial detail template selected in the admin.

The message names live in `src/preview/bridge.js`. Keep additions there rather
than introducing admin-only preview markup.

## Admin environment

Set `VITE_FRONTEND_URL` to the storefront origin when it cannot be inferred
from the admin domain. Local development defaults to `http://localhost:3000`.

Example:

```env
VITE_FRONTEND_URL=https://niusir.com
```

Draft edits remain local to the designer. Reordering or adding a module only
updates the preview; the API is called after the user presses **保存页面** or
**保存配置**.
