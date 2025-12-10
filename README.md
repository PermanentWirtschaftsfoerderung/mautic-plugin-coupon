# Instructions: Plugin for sending emails with assigned coupons

This plugin allows you to send coupons to contacts via email. Each contact can be assigned one or more coupons, which are automatically generated as QR codes.

## Installation

-   Add the plugin code to the Mautic instance directory: /docroot/plugins/
-   Install the Endroid\QrCode package. This package is required for generating QR codes.
-   Clear the cache.
-   Execute the following command in the console: php bin/console mautic:plugins:install

This automatically creates the required tables and the contact field.

## Import coupons

Before coupons can be sent, they must be imported into Mautic. To do this, go to the domain/s/couponing/imports page or click on Coupon Imports in the menu. The required structure is also described again on this page. The plugin only accepts CSV files with the columns coupon and category, which must be written exactly as specified, otherwise the script will not recognize the data. The coupon column contains the actual code, for example AAAA-WWWWW-CCCC, which is later automatically generated as a QR code. The category column is important for assignment within the campaign and should be unique to avoid overlaps.

## Sending coupons

Coupons are sent exclusively via Mautic campaigns. To do this, select an action in the campaign and choose Couponing. You can then assign a unique name to the action and select the category that was specified during import. This allows you to assign coupons to specific campaigns. In the email itself, you can design the layout as usual, but you must ensure that the contact field {contactfield=coupon} and {contactfield=coupon_text} is used. This placeholder is automatically replaced by the assigned coupon. If it is not used, the QR code can be generated but cannot be displayed in the email. In addition, you can adjust the size of the QR code in pixels (default value 200 px) and optionally specify alternative text if all coupons in the selected category have already been sent. It is also possible to save the QR code locally in the instance by activating the corresponding checkbox.

# License

Copyright (C) 2025 permanent. Wirtschaftsförderung GmbH & Co KG

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.