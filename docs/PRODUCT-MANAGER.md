# TechCloud Product Manager

This plugin is active on the local review installation. Open [Products → Product Manager](http://localhost:8129/wp-admin/edit.php?post_type=product&page=tc-manager) with a WooCommerce manager account. The [shop](http://localhost:8129/shop/#tc-catalog) still has the original demo service. No approved supplier catalogue has been supplied.

## Update prices or stock

1. Select **Export catalogue CSV** for the current simple products with SKUs, or download the [blank template](../plugins/techcloud-commerce/techcloud-products.csv). Treat the SKU column as text. Preserve case and leading zeros.
2. For a price update keep just `sku,price`. For stock keep `sku,stock`. Save as UTF-8 CSV, up to 250 rows and 1 MB per batch. Do not upload stale stock totals with a price update.
3. Choose **Prices only**, **Stock only** or **All supplied fields**. Blank cells keep existing values. Zero stock is an explicit change. To add products, choose all fields and tick **Create unknown SKUs as drafts**. A typo can otherwise create an unintended draft.
4. Select **Preview changes**. Correct every error before continuing. Review the before and after values and select **Apply changes** within 15 minutes. Refresh the preview if a product changed.
5. Check the products in WooCommerce. For new drafts, verify images, details, categories, virtual or physical fulfilment, tax and shipping settings before publication. New products default to physical simple products. Publish separately after approval.

The **Quick editor** reviews up to 20 products at a time. Preview and apply edits on the current page before navigating away. Add missing SKUs in the regular product editor. The plugin leaves images, descriptions, categories and variations to WooCommerce.

| Column | Meaning |
| --- | --- |
| sku | Required unique product code. Starts with a letter or digit. Use letters, digits, spaces, periods, hyphens, underscores, slashes or plus signs. |
| name | Plain text, required on creation. |
| price | Regular SGD unit price with up to two decimal places. Keep above any existing sale price. |
| stock | Absolute number of units available. Enables quantity tracking. Backorder rules still apply. |
| mode | `buy` for purchase and quote requests, or `quote` for enquiries only. A new quote-only product can omit price. |
| tiers | `5:3\|10:7` gives 3% off from five units and 7% off from ten. Enter a single hyphen to clear. |
| cost, markup | Optional calculator. Leave price empty. A cost of 80 and markup of 25 produces a price of 100. Only the resulting price is stored. |

Example rows for a local draft review, using illustrative amounts

```csv
sku,name,price,stock,mode,tiers,cost,markup
EXAMPLE-LAPTOP,Example laptop,,15,buy,5:3|10:7,800,25
EXAMPLE-SETUP,Example installation,,,quote,,,
```

## Reverse a batch

Under **History**, expand a batch, check its contents, confirm and choose **Reverse batch**. This restores changed fields and moves untouched drafts created in the batch to Trash. A changed managed field, published draft or revised draft can block the whole reversal. Review affected SKUs individually if there have been orders or edits. Do not overwrite stock consumed by orders. Keep a database backup before large imports. History is local to this plugin and does not reverse outside notifications or downstream integrations.

## Review purchasing and quotes

Each catalogue item has a **Request a bulk quote** link. Shoppers can combine items, adjust quantities and continue to the existing Contact form. The editable message includes product names, quantities and SKUs where available. Requests go to private Enquiries. With JavaScript or browser storage unavailable, the link opens a single-item enquiry with the product already filled in. For direct sales, select **Buy and quote** on eligible simple products and set their approved price. Select **Quote only** when sales staff need to price the item individually.

Quote mode blocks purchasing while the plugin is active. Leave sensitive prices out of the public catalogue. Review quote-only products before disabling the plugin, since WooCommerce can sell priced products without its purchase restriction. Discounts use the best matching quantity tier per cart line on the current unit price, including active sale prices. Standard coupons can still apply. Confirm discount and coupon policy before launch.

## Local setup and verification

With the existing WooCommerce fixture and TechCloud Content active, run from the project root.

```sh
docker-compose up -d wordpress
./scripts/local-wp.sh plugin activate techcloud-commerce
./scripts/local-wp.sh --user=techcloud-admin eval-file /scripts/check-commerce.php
```

The integration test uses temporary products in the loopback fixture and intercepts mail. The separate local browser review covered CSV download, preview, validation, apply, history, reversal, quick edits, Grid/List, quote transfer and discounted cart and checkout at representative widths from 320 to 1440 px. The 250-draft local CLI test used about 132 MB peak memory. Check the staging host's memory and request limits, database transactions, background jobs, payment integration and test mail delivery before considering launch. Use smaller batches if resources are tight.
