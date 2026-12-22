# Plandalf for PrestaShop

Add a Buy button, a Checkout on the page or a Deadline timer. Sellers need a [Plandalf account](https://plandalf.com). Checkouts are [Free for your first $2k in sales](https://plandalf.com/pricing). Plandalf handles these purchases separately. The module leaves PrestaShop’s cart, checkout, orders and prices unchanged.

## Install

Use PrestaShop 8.2 or 9 with a [PHP version supported by that release](https://api.prestashop-project.org/prestashop). Download **plandalf.zip** from the [latest release](https://github.com/plandalf/plandalf-prestashop/releases/latest/download/plandalf.zip). In **Modules → Module Manager**, choose **Upload a module**, select the ZIP and choose **Configure** beside Plandalf. Installation enables the module. In multistore, select one shop before configuring it and repeat for each shop.

## Configure and test

Enter a hostname such as `admin.plandalf.dev` (default), without a scheme, port or path. Only subdomains of plandalf.dev are accepted. Deadline timers need your shop’s own Plandalf host. Choose a default mode and save. Live is the default.

**Add your site's address in Plandalf under Settings → Advanced → Test domains and connect a Stripe test account. Without both the Checkout is live even when you choose Test.** Check for the yellow Test mode strip before using a test card. See [Test mode](https://plandalf.com/docs/get-started/test-mode).

## Add an element

1. Choose **Buy button** to open a Checkout on click, **Checkout on the page** to show it directly, or **Deadline timer** to display time remaining.
2. Enter the Checkout slug or paste its link. The module takes the last path segment. For a Deadline timer, enter its slug. For a button, enter the text shoppers will see.
3. Choose the home page, the product page below the buy area, above the footer links or page text. For the product page, enter a product ID to show the element on one product, or leave it blank for every product. Placement depends on your theme. For page text, save the element and copy its tag from the list into a plain paragraph of its own in the page editor. Save the page.
4. For a Checkout, use the shop mode or override it. For a button, choose a centred box, side panel, bottom sheet or full screen. Optionally enter a size and a Deadline timer slug to apply. For a timer choose in the page, floating bar or strip at the top.
5. Choose **Save element**. Open the public page signed out. Use **Edit**, **Switch off**, **Switch on** or **Delete** in the list to manage each element.

## Browser requests and launch

The shopper’s browser loads one asynchronous script from `https://<host>/js/plandalf-sdk.js` on pages with a Plandalf element. **Load on every page** includes it on other storefront pages too and defaults to No. The script contacts Plandalf to display content and may fetch Checkout details before a click. No API key or server request to Plandalf is needed. The module leaves your content security policy unchanged. See the [required sources](https://plandalf.com/docs/help/troubleshooting#csp).

Before launch, check the production address is outside Test domains, select Live, review element overrides and purge any external page caches. Check the item, amount and mode signed out.

## Remove

Remove tags from page text first. Disabling hides automatic placements but leaves settings and plain tags. Uninstall through Module Manager to delete saved settings and elements across shops. Clear external caches afterwards.

## Development

Run `./test.sh` with PHP, zip and unzip to test and build `dist/plandalf.zip`. The module uses the [Academic Free License 3.0](LICENSE).
