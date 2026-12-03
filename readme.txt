=== TellShip Rates for Australia Post ===
Contributors: tellship
Tags: woocommerce, shipping, australia post, shipping rates, checkout
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Australia Post shipping prices at WooCommerce checkout for stores in Australia, worked out from Australia Post's published prices.

== Description ==

TellShip Rates for Australia Post shows each shopper what Australia Post charges for their cart and their address. The prices are calculated from Australia Post's published MyPost Business prices, so there is no Australia Post API key to request and no credentials to enter.

It prices parcels sent from Australia, within Australia and to other countries, in Australian dollars.

**What it does**

* Shows Parcel Post and Express Post to shoppers in Australia, and International Standard and International Express to shoppers in other countries.
* Lets you switch each service on or off and give it your own name.
* Prices on the savings band of your MyPost Business account, Band 0 to Band 5.
* Adds or takes off a percentage per service.
* Prices a cart as an Australia Post satchel when it goes in one: tick the satchels you send in, extra small to extra large, and say the heaviest you put in each.
* Packs other carts into the boxes you describe, with packing rules for products that always ship together, and prices a cart that needs several parcels as several parcels.
* Handles GST: a price within Australia already includes it, so it is shown as part of the price and not added again. Prices to other countries have none.
* Offers free shipping above an order value you choose.
* Falls back on a flat rate you set when a cart cannot be priced or the rate service cannot be reached.
* Shows all services or only the cheapest, and rounds prices up to 5 cents, 50 cents or the dollar if you want.
* Keeps a rate log on your site: every quote with the steps behind its price.
* Has a Test Rates screen to try a destination and a weight before you go live, and setup checks that say what still needs you.

**What it does not do**

It prices shipping. It does not print labels, book pickups or track parcels. Prices are Australia Post's published ones for the band you choose; nobody can verify your band for you, so check it against your account. Signature on delivery and extra cover are not priced. Stores outside Australia are not priced.

TellShip is not affiliated with or endorsed by Australia Post. Australia Post and its product names are trade marks of the Australian Postal Corporation.

== External services ==

This plugin is an interface to TellShip's rate service, and does not price anything without it. The service holds Australia Post's published prices and calculates every price.

**The service:** TellShip rate service, at `https://ap-ratecard.tellship.com`, run by TellShip.

**When the plugin contacts it, and what it sends:**

* Nothing, until you click "Connect to TellShip" on the plugin's screen. Activating the plugin contacts nobody, and checkout shows no prices from it until you connect.
* When you connect: a request to register the store. Nothing about the store is sent, not even its address. The service answers with a store id and a secret, which the plugin keeps in your site's options and sends with every later request.
* When you open or save the plugin's settings: your settings. These are the postcode you ship from, the services you switched on and their names, your percentages, your savings band, rounding, free-shipping threshold and flat rate.
* When you save your packaging, and each time a price is needed: your boxes, packing rules and the satchels you ticked.
* Each time a price is needed, at checkout, on the Test Rates screen and in the setup checks: the destination postcode and country, the cart's weight, size and order value, and for each product in the cart its id, SKU, name, quantity, weight and dimensions.
* When you paste a licence key: the key is sent with each request so the service can check your plan.

The plugin sends no shopper names, street addresses, email addresses, phone numbers or payment details.

The service's terms: [https://tellship.com/apps/tellship-auspost-rates/terms](https://tellship.com/apps/tellship-auspost-rates/terms)
The service's privacy policy: [https://tellship.com/apps/tellship-auspost-rates/privacy](https://tellship.com/apps/tellship-auspost-rates/privacy)

**Plans.** The service is free for 100 quotes a day. A quote is one price lookup for a cart. Paid plans allow more quotes a day and are sold through Freemius at [tellship.com](https://tellship.com/apps/tellship-auspost-rates#plans); the plugin itself contains no payment code and no locked features. Past your daily limit, shoppers get your flat rate until the next day.

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Set your store's address and currency under WooCommerce > Settings > General: an Australian address with its postcode, and Australian dollars.
3. Open WooCommerce > TS AusPost Rates and click "Connect to TellShip". The screen says what is sent to the rate service; nothing is sent before you click. Then check the ship-from postcode, choose your services and your savings band, and save.
4. Add the "TellShip Australia Post Rates" method to a shipping zone that covers Australia, under WooCommerce > Settings > Shipping. To sell to other countries, add it to a zone that covers them too.
5. Try a destination on the Test Rates screen. The Overview says "Live at checkout" when everything is in place.

== Frequently Asked Questions ==

= Do I need an Australia Post API key? =

No. Prices are calculated from Australia Post's published prices.

= What is a savings band? =

Australia Post discounts its MyPost Business prices by the band your account is on, Band 0 (no discount) to Band 5. Choose the band your account shows. On the wrong band every price at checkout is wrong.

= Are the prices with or without GST? =

Prices within Australia include GST. If your store charges tax on shipping, the plugin hands WooCommerce the price split into its cost and its GST, so the shopper pays Australia Post's price and no more. Prices to other countries do not include GST. Your flat rate is what the shopper pays, GST included.

= When is a cart priced as a satchel? =

A cart going within Australia is put in the smallest ticked satchel that takes it; otherwise it goes in your boxes. Satchels are not used to other countries.

= Which countries are priced? =

Parcels sent from Australia: within Australia, and to the countries Australia Post's international services cover.

= What happens if the rate service cannot be reached? =

Shoppers are offered the flat rate you set. If you set none, the plugin offers nothing and your other shipping methods are used.

= Is it free? =

Yes, for up to 100 quotes a day. Paid plans raise that limit.

= What is removed when I delete the plugin? =

Its settings, its saved store id and secret, your licence key and the rate log table are removed from your site.

= Where is the source of the admin screens? =

The built JavaScript is in `admin/build`. Its source is included in `admin/src`, and is built with `@wordpress/scripts` (`npm install && npm run build` in `admin`).

== Screenshots ==

1. Overview: whether the store is live at checkout, and the setup checks.
2. Services and pricing: the services you offer, your savings band and percentages, with a preview of the checkout.
3. Packaging: Australia Post satchels, your boxes and packing rules.
4. Test Rates: the prices for a destination and a weight, with the steps behind each.
5. Rate log: every quote, and why it came out as it did.
6. Checkout: the Australia Post services a shopper is offered.

== Changelog ==

= 1.0.0 =
* First release: Australia Post prices at checkout for stores in Australia.
