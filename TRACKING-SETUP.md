# Storefront tracking with Web GTM

In Store Admin → Settings → Analytics & conversion tracking, enter the marketer's **Web GTM Container ID** (`GTM-…`). Clear the ID to disable storefront tracking. A valid ID loads the Web container and provides the data layer. Delivery to Meta and GA4 depends on the marketer's published Web and Server workspaces.

## Data layer

| Store action | Custom Event |
|---|---|
| Initial load and each storefront navigation | `page_view` |
| First time reaching 90% of a scrollable page | `scroll` |
| New Arrival, All Products and individual categories | `view_item_list` with `item_list_id` and `item_list_name` |
| Product detail | `view_item` |
| Order Now product selection | `select_item` |
| Cart addition or removal | `add_to_cart`, `remove_from_cart` |
| Checkout opened, delivery area changed, payment submitted | `begin_checkout`, `add_shipping_info`, `add_payment_info` |
| New COD order or verified payment | `purchase` |

Events include page context and `event_id`. Purchase uses `purchase-<receipt number>`, and its ecommerce object includes the order total, BDT currency, shipping, items and transaction ID. Confirmed purchases include `purchase_matching` with SHA-256 hashes from the order. Optional details are omitted when unavailable. The legacy `user_data.name`, `user_data.phone` and `user_data.address` variables remain readable on Web Purchase. Leave them out of tag parameters and use the hashed matching variables below.

## Web GTM

1. Optionally merge `gtm/gtm-ecommerce-events-import.json` into the Web workspace. Review conflicts and replace equivalent definitions. Verify the **GA4 Measurement ID** against the intended data stream.
2. On the Google tag, use `server_container_url = {{Server GTM URL}}` and **Initialization – All Pages**. The import pre-fills the Stape URL supplied for this store. Confirm it matches **Server GTM → Admin → Container Settings**. Update the constant if the server URL changes. Keep `send_page_view=false` with the supplied explicit `page_view` tag. If using the supplied `scroll` tag, turn off GA4 enhanced measurement's automatic scroll events to avoid counting both.
3. Configure the browser Meta Pixel in Web GTM. Trigger one Purchase on custom event `purchase` and set its event ID from `DLV - event_id`.
4. The import includes **Stape - Purchase matching**, which posts confirmed Purchase events to `/data` using the shared event ID and SHA-256 matching fields. Keep it as the single Web tag sending Meta Purchase data to `/data`. If the workspace uses an existing Stape Data Tag for this purpose, keep just one of these tags. The import requires `ad_user_data` consent for the matching tag. Verify the workspace’s consent setup and apply its marketing consent requirements to the browser Pixel.

## Server GTM

1. Set the tagging URL under **Admin → Container Settings**. Configure the GA4 Client for `g/collect` and Stape **Data Client** for `/data`.
2. Configure the Meta CAPI tag in the Server workspace with the same Pixel ID as the browser tag and the Meta token from Events Manager. Use **Inherit from client** and enable automatic user-data and server-event mapping. Fire Purchase only for `purchase` claimed by the Stape Data Client. Keep existing Meta Purchase tags from firing for the same event via other clients. For GA4 forwarding, scope your server GA4 tag to the GA4 Client.
3. Preview both workspaces and place a new test order. Web Preview should show `purchase` once and the shared event ID. Server Preview should show `/data` claimed by Data Client, followed by the Purchase event and its Meta CAPI tag. Check the outgoing Meta request for `event_id` and matching keys such as `ph`, `fn` and `ln`. GA4 follows its own `g/collect` request. Use a Meta test event code in the server tag during verification and clear it after testing. Publish the workspaces once verified.

[Google server-side routing](https://developers.google.com/tag-platform/tag-manager/server-side/send-data?option=GTM) · [Stape Data Tag](https://stape.io/helpdesk/documentation/data-tag) · [Stape Data Client](https://stape.io/helpdesk/documentation/data-client) · [Stape Meta CAPI tag](https://stape.io/helpdesk/documentation/facebook-capi)

If Server Preview lists only Summary, confirm that Web Preview has connected to the Web container stored in Store Admin and that a storefront `g/collect` request is going to the configured Stape host. Open the tagging URL with `/test` in the same browser profile as Server Preview to check whether requests show up in the preview session. A visible request with no event points to client configuration. An event with no tag firing points to the server tag or trigger. [Stape preview troubleshooting](https://stape.io/helpdesk/documentation/server-gtm-container-is-not-receiving-requests-solution)
