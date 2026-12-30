# TechCloud WooCommerce setup

For the 21 December local catalogue and purchasing changes, see the [Product Manager guide](PRODUCT-MANAGER.md). The plugin requires WooCommerce and TechCloud Content. Include the plugin and the store stylesheet changes together for staging review.

## Client direction · 28 December 2026

Every catalogue item offers a bulk quote. Use **Buy and quote** for items TechCloud sells online at a listed price, and **Quote only** for items the team prices individually. Shoppers can go straight to checkout for eligible items without waiting for a quote. A bulk enquiry records the items and quantities for the sales team. HitPay is the intended gateway for purchases. The local review uses offline checkout until TechCloud provides merchant access for sandbox testing.

## Current state on 17 December 2026

The public header points to [Shop](https://techcloud.sg/shop/), which displays the existing IT equipment enquiry page. The local WordPress site has a working [shop](http://localhost:8129/shop/) using WooCommerce 11.3.2, the TechCloud theme, SGD and the existing Terms page. The sample product is virtual and costs S$1 for testing. The only enabled payment method is an offline test method. TechCloud still needs to confirm its launch products, fulfilment, tax and merchant settings.

## What to send TechCloud

Share the [one-page client checklist](../output/pdf/TechCloud%20WooCommerce%20Launch%20Checklist.pdf). Ask the team for a product sheet marking which SKUs allow direct purchase, images, approved prices and GST treatment, delivery or licence fulfilment rules, HitPay merchant access, the order mailbox and the launch reviewer.

## Reopen the local review

From the project root, start the existing WordPress container. The shop, product and test order are already in the local volume.

```sh
docker-compose up -d wordpress
```

On a freshly seeded local fixture, prepare the Terms page first, then install the tested plugin version and configure the review. The setup script is scoped to the local project host and uses a named SKU to avoid duplicating the sample.

```sh
./scripts/local-wp.sh eval-file /scripts/prepare-terms-review.php
./scripts/local-wp.sh plugin install woocommerce --version=11.3.2 --activate
./scripts/local-wp.sh eval-file /scripts/prepare-store-review.php
```

The local Shop reuses page 12. Cart, Checkout and My Account use distinct WooCommerce pages. Checkout links to Terms page 56. Production page IDs should be discovered from their slugs. The theme integration is in `theme/techcloud/inc/woocommerce.php` with scoped styles in `assets/store.css`.

## Staging and launch steps

| Step | Owner | Action and acceptance check |
| --- | --- | --- |
| 1. Confirm the catalogue | TechCloud | Return the checklist with products marked for purchase or quotation. Identify physical items, digital goods, stock ownership and fulfilment contacts. |
| 2. Prepare the store | Website team | Back up the current live site. Use a private staging copy, suppress outbound customer mail there, and use the provider's test mode. Compare the active theme with the reviewed source and apply the WooCommerce support files. |
| 3. Set the pages | Website team | Assign the existing Shop page under WooCommerce → Settings → Products. Replace the placeholder title and body after saving a copy. Under Advanced, assign separate Cart, Checkout and My Account pages and select the published Terms of Service. Confirm the header and footer Shop links. |
| 4. Configure trading rules | TechCloud finance and operations + website team | Set approved territories, currency, GST treatment and price display. Configure shipping zones and charges for physical items, and fulfilment for licences. Test an eligible address, an excluded address, a virtual-only cart and a mixed cart where applicable. |
| 5. Connect payments and email | TechCloud account owner + website team | The company account owner completes merchant verification and the provider's secure connection. Test success, decline, cancellation, duplicate callbacks and refund using the chosen gateway. Confirm amounts, order status and stock. Verify customer receipt and admin notification in the intended test inboxes. |
| 6. Approve and open | TechCloud reviewer + website team | Review the checkout privacy and returns wording, exercise guest checkout and account order history, and check desktop and mobile. After launch approval, deploy the reviewed changes, enter live merchant settings, exclude cart/checkout/account and session responses from full-page caching, and verify two separate visitor carts. Check the first authorized live transaction in the gateway and WooCommerce. |
| 7. Operate and recover | TechCloud operations + website team | Manage products under Products and review orders under WooCommerce → Orders. Confirm payment status before fulfilment. If launch checks fail, pause checkout and restore the Shop enquiry destination while preserving any orders already received. |

Configuration references are available in [WooCommerce settings](https://woocommerce.com/document/configuring-woocommerce-settings/) and [WooCommerce pages](https://woocommerce.com/document/woocommerce-pages/).

## Local verification

The browser followed Shop → Demo IT service → Add to cart → Cart → Checkout → order received. WordPress recorded order 103 with one item, SGD 1.00, offline method and On hold status. Storefront, product, cart, account and checkout layouts passed overflow checks at 320, 390, 820 and 1440 px. Merchant settlement, physical shipping, tax calculation and inbox delivery still require the company configuration and staging tests above.
