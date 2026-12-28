# Nook — furniture for real rooms

A [front door that barely clears the shoes](https://www.reddit.com/r/organization/comments/wmtzmx)
gave the shop its first hallway brief. **Slip** (NK-081) holds shoes on a slant in a cabinet
just 19 cm deep. **Stride** (NK-088) gives up another 12 cm of floor space in exchange for
a seat where you can tie your laces.

The same trade-offs run through the collection. Pale oak, brushed steel and chalk textiles
form the base. Tomato red and ultramarine pick out the parts people touch, from the legs
that swing out under the Kite table to the pull tabs on a toy bin.

See the [Austrian E-Commerce-Gütezeichen checklist](nook-guetezeichen.md) for the legal pages, checkout tests and open merchant obligations.

## Catalogue and photography

[The product file](../packages/site_package/Resources/Private/Data/Shop/products.json)
contains 200 fictional products in ten categories. Prices are in euros and measurements
are in centimetres, width × depth × height. Round pieces use diameter × height.
For sets, put the quantities after the measurements so the finder uses the width of
one piece. For adjustable widths, write the range from smallest to largest, as in
`84–128 × 30 × 75 cm`.
The specifications describe concepts for the demo shop.

Keep each SKU stable when editing a product. In the shop, `problem` is the short description
and `description` explains how the piece works. `imagePrompt` describes its shape and
materials. The three entries in `imageAlt` follow the planned views for each SKU.

Keep the German, Hungarian and Simplified Chinese files beside the English sources.
Each entry uses the same SKU, model name, measurements, image order and review
positions. Prices, star ratings and slugs come from the original catalogue.
`sitepackage:seed-shop --require-images --dry-run` validates all three files.
Run it without `--dry-run` to save product translations, WS Commerce attribute
values and localised FAL references. The images themselves remain shared.

The site package keeps product links and reviews on the original product.
TYPO3 normally copies inline children when it synchronises excluded fields.
The [TCA override](../packages/site_package/Configuration/TCA/Overrides/tx_wscommerce_domain_model_product.php)
keeps these relationships editable on the original. The review partial renders
the matching translation only for approved demo entries whose text still
matches the source. Editing or removing a shop reply takes precedence.
Refresh the Solr page index after changing the catalogue or moderation state.

| File under `public/fileadmin/nook/<SKU>/` | Shot |
| --- | --- |
| `1.webp` | The whole piece in the studio, with a clear outline |
| `2.webp` | A close view of the joint, surface or moving part |
| `3.webp` | The piece in a room, showing how much space it needs |

Check the alt text against the finished image, especially when substituting a different
view. Run `ddev exec vendor/bin/typo3 sitepackage:seed-shop --dry-run --require-images`
to check for the 600 expected files without changing the shop.

## Product types

Use **Product types** above the [collection](https://webconsulting-typo3-lab.ddev.site/extensions/shop/catalogue/#collection) to open the seven examples. The catalogue has 200 public entries and nine additional simple products sold through a parent. The pieces inherit their parent's photos. The 203 simple items use their own price, stock and estimated weight in kilograms.

| Type | Example | Try this |
| --- | --- | --- |
| Simple | Dimple jewellery drawer · NK-119 | Choose a lining or add a fictional engraving. Plain pieces such as the Cove chair support quick add. |
| Configurable | Noon blackout panels · NK-117 | Select a width and drop. The bag contains one of NK-201 to NK-204. |
| Grouped | Duet nesting tables · NK-046 | Accept the suggested quantities, or set one to zero. The two tables can be edited and removed independently. |
| Fixed bundle | Snug cushion pair · NK-187 | Use the dropdown and radio group. Two striped cushions add €6 and 5% to the €95 base price. |
| Dynamic bundle | Relay coffee station · NK-140 | Keep the required base checked and select several optional accessories. Each selection contributes its own price and quantity. |
| Virtual | Breakwater consultation · NK-093 | Enter a sample date and choose discussion topics. There is no physical delivery or booked appointment. |
| Downloadable | Fjord floor plan · NK-176 | Place a guest order and simulate payment to unlock the two-page 1:20 PDF. |

The [seeder](../packages/site_package/Classes/Command/SeedShopCommand.php) creates native WS Commerce attributes, child links, bundle options, selections, custom options and localized labels. Run TYPO3 extension setup first to add the order item snapshot column. The seed registers the [Fjord plan](../packages/site_package/Resources/Private/Data/Shop/nook-fjord-1-20.pdf) in private TYPO3 storage under `var/nook-downloads/`, outside the web root.

DDEV restores the private copy on startup because Mutagen excludes `var/`. If the file disappears while DDEV is running, run `ddev nook-download`. This preserves existing files and makes no database changes. Rerun the shop seed if the restored database lacks the file reference.

The order view issues a personal link only after simulated payment. WS Commerce serves the file and counts each download. The seeded limit is five downloads in seven days. A withdrawal or refund revokes the link. The demo creates the purchase row directly to avoid dispatching real fulfilment email. Use only fictional text for custom options. Public database snapshots exclude carts, order lines and purchases.

## From Reddit discussions to products

The discussions below informed the design briefs. Each row groups concepts that explore
a similar constraint. The names, solutions, dimensions and prices are original catalogue
copy. The links document what people asked about and imply no endorsement of the products.
Use the three digits after `NK-` to find an item.

### Shelving

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 001, 002, 004, 008, 013, 016 | [A low window in a studio](https://www.reddit.com/r/InteriorDesign/comments/1whl9dy/micro_studio_what_would_you_do_with_this_empty/) and [a growing library in a small nook](https://www.reddit.com/r/HomeDecorating/comments/17qkvy9/whats_the_best_way_to_do_shelvingbookcase_without/) | Use low bays, a corner, steps or a rotating shelf to bring spines and covers within sight. |
| 003, 012 | [One room doing several jobs](https://www.reddit.com/r/InteriorDesignAdvice/comments/1q7yq8t/renting_a_home_and_drives_me_crazy_how_this_whole/) and [a 6 ft 10 in living room](https://www.reddit.com/r/DesignMyRoom/comments/1w4uwly/please_help_me_with_my_narrow_living_room/) | Use the back of a sofa or a low, see-through divider as the edge of a room. |
| 005, 010 | [Utility doors in the living room](https://www.reddit.com/r/ApartmentHacks/comments/13o2tpd) and [shelving under the eaves](https://www.reddit.com/r/organization/comments/12glnpu) | Roll shelves away when access matters or step them down to match the roof. |
| 006, 009, 014 | [Keeping records upright](https://www.reddit.com/r/vinyl/comments/uy6gvq) and [fitting consoles into a living room](https://www.reddit.com/r/femalelivingspace/comments/1mytem8) | Give collections dividers, sliding fronts and space for cables. |
| 007, 018 | [Too many plants for one sill](https://www.reddit.com/r/houseplants/comments/16mtmw3) and [art without wall fixings](https://www.reddit.com/r/ApartmentHacks/comments/zyz5i8) | Extend an existing surface with a clamp or a weighted base. |
| 011, 017 | [Shared clothes storage](https://www.reddit.com/r/ApartmentDesign/comments/i5qjzr) | Split a tall shelf opening into two useful levels. |
| 015, 019, 020 | [Keeping projects in one bedroom](https://www.reddit.com/r/crafting/comments/1hszlm8) and [tidying toys between sessions](https://www.reddit.com/r/lego/comments/1dbdsyq) | Preserve work in progress in pull-out trays, small bins and divided drawers. |

### Seating

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 021, 024, 028, 029, 036 | [Finding a very small reading chair](https://www.reddit.com/r/malelivingspace/comments/1pl5xga/readinglounge_chair_that_is_very_small/) and [keeping a route through the room](https://www.reddit.com/r/DesignMyRoom/comments/1w4uwly/please_help_me_with_my_narrow_living_room/) | Limit depth, turning radius and swing so people can still pass a seated reader. |
| 022, 025, 032, 034, 037 | [Seating visitors with fewer chairs](https://www.reddit.com/r/minimalism/comments/1js9vye) | Stack, nest or fold the guest seats, or store a blanket under the cushion. |
| 023, 030, 040 | [Getting a couch upstairs](https://www.reddit.com/r/theydidthemath/comments/1hy7fig) and [rearranging a narrow lounge](https://www.reddit.com/r/DesignMyRoom/comments/1us0l8u/long_and_narrow_living_room_trying_to_figure_out/) | Move the sofa in small sections and choose which end gets an arm or a return. |
| 026, 027, 031 | [Counter seats or a dining area](https://www.reddit.com/r/ApartmentDesign/comments/hf2zgm) and [dinner and games at one table](https://www.reddit.com/r/boardgames/comments/17vhdcr) | Fit seats beneath the worktop and give them support for longer evenings. |
| 033, 038 | [A room for work and overnight guests](https://www.reddit.com/r/interiordecorating/comments/1khpce9/does_anyone_have_an_office_that_doubles_as_a/) | Turn an ottoman or daytime seat into a spare bed. |
| 035, 039 | [An empty bay beneath a window](https://www.reddit.com/r/InteriorDesign/comments/1whl9dy/micro_studio_what_would_you_do_with_this_empty/) and [no dedicated art room](https://www.reddit.com/r/ArtistLounge/comments/1b37a4v) | Make a seat for a specific height or an awkward footprint. |

### Tables

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 041, 043, 044, 049, 056, 057, 058 | [No obvious dining area](https://www.reddit.com/r/femalelivingspace/comments/1rxg8j0/where_to_put_kitchen_table/) and [a table that earns its space](https://www.reddit.com/r/ApartmentDesign/comments/hf2zgm) | Fold away unused places, tuck the straight edge against the wall or move serving dishes off the table. |
| 042, 045, 046, 047, 048, 051 | [A place to put drinks](https://www.reddit.com/r/DesignMyRoom/comments/16p7n0a) and [eating in a tight sitting room](https://www.reddit.com/r/HomeDecorating/comments/1x6npey/is_there_enough_space_for_a_coffee_table/) | Move the surface to the sofa, split it between seats or raise it for supper. |
| 050, 055 | [A narrow balcony](https://www.reddit.com/r/HomeDecorating/comments/1tma36x/need_help_with_small_balcony/) and [moving plants to catch the light](https://www.reddit.com/r/houseplants/comments/1czlkmq) | Borrow the rail for a folding table or stagger pots vertically. |
| 052, 053 | [Crafts in a rental](https://www.reddit.com/r/organization/comments/lhyq9u) and [a temporary play area](https://www.reddit.com/r/lego/comments/1dbdsyq) | Fold away the worktop or sweep loose pieces straight into storage. |
| 054, 059 | [Leaving a board game set up between meals](https://www.reddit.com/r/boardgames/comments/17vhdcr) | Conceal a playing surface or turn it over to return to a plain tabletop. |
| 060 | [Breakfast balanced on bedding](https://www.reddit.com/r/GenX/comments/1k4xv3l) | Bridge the lap with wide sides and give the cup its own recess. |

### Lighting

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 061, 062, 064, 075, 076, 080 | [Missing ceiling lights](https://www.reddit.com/r/ApartmentHacks/comments/rtqgdv) and [dark vaulted ceilings](https://www.reddit.com/r/interiordecorating/comments/1ahf6q7/moving_in_to_a_new_apartment_with_vaulted/) | Bring light in from the side with a long arc, bounce it off the ceiling or route a pendant lead to a socket. |
| 063, 069, 074, 078 | [A desk after dark](https://www.reddit.com/r/Journaling/comments/1ooxcuy/like_to_know_recommendations_on_lighting_for_late/) and [a corner without an overhead fitting](https://www.reddit.com/r/DesignMyRoom/comments/sbrvao) | Put the light on the shelf, frame or surface where the task happens. |
| 065, 070, 072, 077 | [A balcony after sunset](https://www.reddit.com/r/HomeDecorating/comments/1tma36x/need_help_with_small_balcony/) and [an unpowered wardrobe](https://www.reddit.com/r/smarthome/comments/1hvzu9o) | Give the light a battery, a clip or a footprint small enough for a corner. |
| 066, 068, 073 | [Sharing a bedroom with a light sleeper](https://www.reddit.com/r/ReadingSuggestions/comments/1lfgczn/how_to_read_in_bed_without_disturbing_my_spouse/) | Shield the bulb, lower the beam or move the switch closer to the pillow. |
| 067, 071 | [A lamp reflected on screen](https://www.reddit.com/r/4kTV/comments/qzkqr7) and [poor light at the mirror](https://www.reddit.com/r/NYCbitcheswithtaste/comments/1gtx964) | Diffuse the bright point or spread the light around the face. |
| 079 | [A fireplace out of use](https://www.reddit.com/r/interiordecorating/comments/1slpt7q/what_do_do_with_nonfunctional_fireplace/) | Fill a permanently disused recess with a soft lantern. |

### Entryway

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 081, 088, 092, 099 | [Shoes blocking a door](https://www.reddit.com/r/organization/comments/wmtzmx) and [too little clearance for a mat](https://www.reddit.com/r/HomeImprovement/comments/1ra9s24/front_door_clearance_too_low_for_entrance_mat/) | Turn the shoes upright, put them below the seat and reduce the height of the mat. |
| 082, 087, 091, 095, 098 | [Boots, umbrellas, mittens and a bicycle helmet at the door](https://www.reddit.com/r/askTO/comments/1oldxt1) | Separate wet things and give each awkward shape a place to drain or hang. |
| 083, 086, 089, 096 | [Bulky coat storage and dog gear](https://www.reddit.com/r/organizing/comments/1rzpjmt/entry_way_please_help/) and [bags on the floor](https://www.reddit.com/r/SmallHome/comments/1ta74j0/how_do_you_handle_a_small_entryway_without_it/) | Use the back of a door, a table edge or staggered hooks to separate straps. |
| 084, 085, 094, 100 | [Sorting the daily pile of mail, keys and bags](https://www.reddit.com/r/SmallHome/comments/1ta74j0/how_do_you_handle_a_small_entryway_without_it/) | Separate things that need to leave from things that belong at home. |
| 090, 093 | [Front door opening straight into a living room](https://www.reddit.com/r/interiordecorating/comments/1vnur9p/no_entryway_just_a_front_door_straight_into_the/) | Define a landing area with a screen or turn a mirror to face two zones. |
| 097 | [Luggage and guests in a small flat](https://www.reddit.com/r/InteriorDesignAdvice/comments/1udocdm/best_option_for_overnight_guests_in_apartment/) | Unfold a rack for a suitcase in place of a permanent bench. |

### Bedroom

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 101, 109 | [Clothes between wears](https://www.reddit.com/r/organization/comments/yuzuhg) | Air a shirt, trousers or tomorrow’s outfit on its own rail. |
| 102, 103, 111 | [Wardrobes on both sides](https://www.reddit.com/r/DesignMyRoom/comments/1kljnw6) and [renting with no space for nightstands](https://www.reddit.com/r/DesignMyRoom/comments/16sy57u) | Carry the book and phone on the bed frame, headboard or mattress edge. |
| 104, 105, 120 | [Under-bed storage in a narrow bedroom](https://www.reddit.com/r/ApartmentHacks/comments/1mjy254/under_bed_storage_options/) | Keep rails slim, recess the wheels or open the bed from above. |
| 106, 110 | [Keeping the light away from a partner](https://www.reddit.com/r/ReadingSuggestions/comments/1lfgczn/how_to_read_in_bed_without_disturbing_my_spouse/) and [occasional guests](https://www.reddit.com/r/InteriorDesignAdvice/comments/1udocdm/best_option_for_overnight_guests_in_apartment/) | Give sleeping places privacy or bring a second mattress out when needed. |
| 107, 112, 118 | [Where pillows go at night](https://www.reddit.com/r/SmallHome/comments/1vn769z/too_many_bed_pillows_where_do_you_actually_put/) and [storing spare bedding](https://www.reddit.com/r/Homeorganization/comments/1rswfp6/where_are_we_putting_blankets_bedding_ect/) | Make a separate place for a cushion, a folded duvet and a blanket that needs airing. |
| 108, 113, 115, 116 | [Sharing a tiny wardrobe](https://www.reddit.com/r/ApartmentDesign/comments/i5qjzr) and [finding room for laundry](https://www.reddit.com/r/laundry/comments/1na4ib6) | Separate rows and loads, pair clothes vertically and add a compact rail. |
| 114, 119 | [No space for a vanity](https://www.reddit.com/r/MakeupAddiction/comments/zfe3de) and [tangled chains in small boxes](https://www.reddit.com/r/TheGirlSurvivalGuide/comments/1wpxtek/how_do_you_store_your_jewelry_in_small_spaces/) | Hide a dressing area in a desk or split a jewellery tray into levels. |
| 117 | [Morning light through curtains](https://www.reddit.com/r/InteriorDesignHacks/comments/1irg8qh) | Bring the leading edges together from top to bottom. |

### Kitchen

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 121, 122, 127, 135, 138 | [One surface for dishes and prep](https://www.reddit.com/r/Apartmentliving/comments/1jp1skw) and [a tiny open kitchen](https://www.reddit.com/r/ApartmentHacks/comments/1rebdbh/hacks_for_tiny_open_kitchens/) | Span the sink to chop or drain, or roll out extra worktop only while cooking. |
| 123, 124, 128, 129, 130 | [Pans in very few cabinets](https://www.reddit.com/r/CleaningTips/comments/1vp43ok/how_are_you_organizing_your_pots_and_pans_in/) and [where to put utensils](https://www.reddit.com/r/kitchenremodel/comments/1m4qrjg) | Keep pans upright and give lids, tools and mugs a separate layer. |
| 125, 126, 131 | [A rental without a pantry](https://www.reddit.com/r/organization/comments/epyy1k/rental_advice_small_kitchen_bathroom/) | Pull spices out of a narrow gap, use both sides of a door or rotate the back row forward. |
| 132, 133, 134, 140 | [Fresh produce on a crowded counter](https://www.reddit.com/r/declutter/comments/17resar) and [everyday appliances](https://www.reddit.com/r/organizing/comments/1n0ttbd/how_are_you_hiding_countertop_appliances/) | Stack baskets, share a drip tray, slice bread on the lid or put tools under the brewer. |
| 136, 139 | [Sorting food scraps and recycling in a flat](https://www.reddit.com/r/Brooklyn/comments/1k5b5lr) | Take waste off the preparation surface with a door clip or stack the bins. |
| 137 | [Cooking from a book that will not stay open](https://www.reddit.com/r/CookbookLovers/comments/1g3jfe4) | Hold both pages above the worktop with two movable fingers. |

### Bath

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 141, 143, 154 | [Tiny pedestal sink](https://www.reddit.com/r/ApartmentHacks/comments/1pi1coy/help_just_moved_into_apartment_with_super_small/) and [awkward waste pipes](https://www.reddit.com/r/organizing/comments/1ws0f8e/under_the_bathroom_sink/) | Wrap the pedestal with open shelves, use the slim gap alongside it or remove a few slats around a trap. |
| 142, 155, 159, 160 | [Too many towels for one rail](https://www.reddit.com/r/BathroomRemodeling/comments/1wkdbp1/i_need_a_better_solution_for_multiple_towels_in/) and [damp towels on hooks](https://www.reddit.com/r/AskAnAustralian/comments/1cz5h54) | Space towels apart to dry, open out the mat and store clean linen vertically. |
| 144, 148, 157, 158 | [Shower storage without adhesive](https://www.reddit.com/r/organizing/comments/1s6bymn/suggestions_needed_for_caddyshelf_in_the_shower/) and [four adults sharing one shower](https://www.reddit.com/r/homemaking/comments/1gm24tc) | Use a screen, corner pole or individual carry basket for separate sets of tools. |
| 145, 146, 147, 151, 156 | [Wet soap on the sink](https://www.reddit.com/r/CleaningTips/comments/1d014ov) and [a crowded vanity](https://www.reddit.com/r/Homeorganization/comments/1wgramr/small_bathroom_always_feel_cluttered/) | Drain wet things, lift them off the rim or fit a second tier into a small footprint. |
| 149, 150, 153 | [No space for a hamper](https://www.reddit.com/r/Homeorganization/comments/1s4preg/where_do_you_keep_your_clothes_hamper/) and [nowhere for spare rolls](https://www.reddit.com/r/Apartmentliving/comments/1ub7fdf/toilet_paper_and_paper_towel_storage/) | Borrow the back of a door, the space below a holder or a small dressing seat. |
| 152 | [Hair tools beside a pedestal basin](https://www.reddit.com/r/organizing/comments/1vn68e3/pedestal_sink_with_zero_counter_space_do_compact/) | Give each cooled tool a sleeve and each cord a separate cleat. |

### Workspace

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 161, 162, 168, 177 | [Packing away an office for dinner](https://www.reddit.com/r/workfromhome/comments/1k918ly) and [hiding a monitor](https://www.reddit.com/r/WFH/comments/180gxhf) | Carry the kit away, close it inside a cabinet or roll up the work surface. |
| 163, 166, 176, 178 | [Working beside a window](https://www.reddit.com/r/femalelivingspace/comments/1j569ki) and [two people sharing an office](https://www.reddit.com/r/homeoffice/comments/1reqbm0/two_person_home_office_layout/) | Keep windows accessible, block a distracting sightline or cover the background of a call. |
| 164, 165, 167, 173, 174, 179 | [A laptop and two displays on one small desk](https://www.reddit.com/r/desksetup/comments/1hxoha6) and [exposed leads](https://www.reddit.com/r/Workspaces/comments/1f5ijvr) | Raise, suspend or separate equipment so the desk edge stays usable. |
| 169, 170, 171, 175, 180 | [Scattered art materials](https://www.reddit.com/r/CleaningTips/comments/1hqie3b) and [no dedicated studio](https://www.reddit.com/r/ArtistLounge/comments/1b37a4v) | Fit drawers, tilts and tool holders to the way the desk changes through the day. |
| 172 | [A printer taking up the desktop](https://www.reddit.com/r/Workspaces/comments/1r0xui5/wfh_ideas_for_the_printer_to_gain_space_on_the/) | Roll it out to reach the scanner and keep spare paper beneath it. |

### Accessories

| SKU suffixes | Reddit discussions | Design response |
| --- | --- | --- |
| 181, 194, 196 | [Privacy without drilling](https://www.reddit.com/r/ApartmentHacks/comments/1ufkc02/sheer_curtainsblinds_in_a_rental_apartment/) and [curtains blown into the room](https://www.reddit.com/r/mildlyinfuriating/comments/l54j1f) | Screen only the lower pane, clip onto existing blinds or add a little weight to the hem. |
| 182, 189 | [Defining zones in a rental](https://www.reddit.com/r/InteriorDesignAdvice/comments/1q7yq8t/renting_a_home_and_drives_me_crazy_how_this_whole/) and [echo at home](https://www.reddit.com/r/homeowners/comments/1x4cpxb/tips_to_reduce_echo_in_house/) | Outline a seating area with a woven border and introduce soft panels on bare surfaces. |
| 183, 187, 190, 195, 197 | [A place to set things beside a sofa](https://www.reddit.com/r/HomeDecorating/comments/1x6npey/is_there_enough_space_for_a_coffee_table/), [seats that are too deep](https://www.reddit.com/r/SofaSnobs/comments/1x759s3/perfect_depth_for_cushions/) and [rings on wooden tables](https://www.reddit.com/r/NoStupidQuestions/comments/1d5v70n) | Move small essentials to the armrest, shorten the seat or protect the surface under a drink. |
| 184, 185, 188 | [Gaps under doors](https://www.reddit.com/r/ApartmentHacks/comments/1mfvrc0/renterfriendly_products_to_close_gaps_under_doors/), [a gloomy corner](https://www.reddit.com/r/DesignMyRoom/comments/sbrvao) and [no holes for pictures](https://www.reddit.com/r/ApartmentHacks/comments/zyz5i8) | Use a movable cushion, reflector or frame stand. |
| 186, 191, 200 | [Rotating plants](https://www.reddit.com/r/houseplants/comments/1czlkmq), [a dining centrepiece](https://www.reddit.com/r/homemaking/comments/14etp5x) and [stems that are too short](https://www.reddit.com/r/Cutflowers/comments/1ds4qvi) | Turn the pot, lower the candle base or hold a few stems upright in a pierced lid. |
| 192, 193 | [Packing away a build](https://www.reddit.com/r/lego/comments/1dbdsyq) and [displaying records](https://www.reddit.com/r/vinyl/comments/uy6gvq) | Give loose pieces a mat that folds up and the sleeve a stand near the player. |
| 198, 199 | [Cooking with a puppy underfoot](https://www.reddit.com/r/puppy101/comments/1qdqyob/the_stay_out_of_the_kitchen_game/) and [a cat claiming the desk chair](https://www.reddit.com/r/TuxedoCats/comments/1j23tec) | Define a kitchen boundary or give a cat a dedicated lookout. |
