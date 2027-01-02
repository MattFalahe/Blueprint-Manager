# Changelog

Below is a summary of all major updates, improvements, and fixes made to **Blueprint Manager**.
Each version entry lists key changes for easier reference and upgrade planning.

---

## Version 3.0.0 (*January 2027*): From Shelf to Contract

**Backwards compatible.** 20 migrations, which only add tables and columns. They run by themselves when SeAT restarts. Container configurations, hangar divisions, library sharing, webhooks, permissions and requests from 2.0 are kept as they are.

**Check your hangar divisions when you upgrade.** The divisions ticked in Settings used to matter only to Detect Containers. The library now shows every copy in them, to everyone who can see that library. If you never saved them, nothing new shows until you do. If you did, look over the ticked list.

**Clear the saved pages after you update.** SeAT can keep showing its saved copy of an old page with the plugin's new scripts, and then buttons do nothing. Run `docker exec -it seat-docker-front-1 php artisan view:clear` once SeAT is back up.

**Copies say free until you charge for them.** Without a programme, or with **Charge for copies** off, the library, the basket and the request say so. If your corporation sells copies, start a programme, add your prices and turn it on.

### 📚 The library

- **It opens on your own corporation.** Other libraries you can see are in a switcher at the top right, and the page remembers which one you used last.
- **Browse with tiles.** Open one of your own shelves, or walk down EVE's blueprint tree. Copies that aren't sold on the market, like most Tech II, sit next to the blueprints they belong with.
- **Whole hangar divisions.** Pick divisions in Settings and every copy in them shows, on its container's shelf or under Unsorted. Originals still only show from a configured container, and a switched-off configuration keeps its container out.
- **Stock you can read.** Each blueprint shows how many copies are free, how many are in a job, and whether it's being copied or researched, with the time left. Click it for every ME, TE and runs combination and where it is.
- **Search looks through the whole library**, whichever shelf you're on.
- **It's fast.** Each blueprint used to be looked up one at a time, so a big corporation waited a long time. The whole library now loads in a handful of queries.

### 🛒 Baskets and requests

- **Ask for several blueprints at once.** Add copies from the library to a basket and send it as one request, with one note and one place to pick up or have it delivered. This replaces the New Request form.
- **Copies are held while you shop.** What's in a basket can't be taken by someone else for 30 minutes, and what's in a sent request stays set aside until it's done.
- **Add everything needed to build something.** Open a Rorqual blueprint, press one button, and all 19 component blueprints under it are listed with the runs you need. Say how many you want to build and the ME you expect. Free copies go first, new copies are asked for where there are none, and you can untick what you have before it goes in the basket.
- **Order copies that don't exist yet.** If the library shows an original, members can ask for copies of it with the runs they need. Blueprints without a free copy say "can be made", and the order, the build list, the basket and the request say it takes longer and how long at most. That time is EVE's copy time without skills or structure bonuses.
- **The request follows the work.** A matching copy job is linked by itself, and the request moves on to Copying and Ready to contract.
- **Contracts are found and checked.** Each request has a key for the contract's description. Blueprint Manager finds that contract, checks who it's for, what's in it and the price, and marks the request delivered when it's accepted. A contract that doesn't match, runs out or is rejected is flagged.
- **Reject a single blueprint** and let the rest of the request go out. Members can cancel their own request until its contract is out.
- **Requests from before 3.0 stay as they are** and are finished by hand, as before.

### 🏷️ Programmes and prices

- **Free or for sale.** Each programme has a **Charge for copies** switch. Off, the library says copies are free. On, every blueprint shows an estimated price, in the list and for each ME, TE and runs combination.
- **Prices.** Set price classes on EVE's blueprint tree, prices for single blueprints, and ME and TE percentages. Members see the price before they ask, and a sent request keeps it.
- **Managers and viewers per programme.** Name an account or a SeAT role. They need nothing more than the View permission.
- **A public shop.** Open a page where anyone can order the copies you pick, without a SeAT account. They name the character or corporation the contract goes to, which has to exist in EVE, and you approve every order before anything is set aside. Off until you open it, and originals are never shown. A guest's order never counts on a member's record in HR Manager, whatever name they type.
- **All programmes in one list**, with their state, managers and requests. Stop one and it keeps its settings and history until you start it again. One that never had a request can be removed.
- **Real places for pickup and delivery.** Search stations, structures and systems SeAT knows. A station is found by the name EVE shows (Jita IV - Moon 4) and by the one newer SeAT versions use (Jita 4 - Moon 4). Pickup is free, delivery can have a fee, and a contract made somewhere else is flagged on the request.
- **A programme is optional.** Without one, requests work and copies are free.

### 📦 Stock

- **A Stock page** with originals, free copies, copies set aside and copies being made, and CSV export.
- **Minimums** per price class or blueprint, with a Discord message when something drops below, and a daily list if you want one.
- **Missing originals.** Tech I blueprints you don't own, and which corporation whose library you can see has them.

### 📈 Statistics, notifications and Diagnostics

- **Copies delivered, ISK quoted and delivered, how long people wait, and the most requested price classes.**
- **Five new notifications:** copies ready to contract, contract needs a look, stock running low, the daily list, and Plugin health. All are off until you tick them.
- **Requesters can be told on Discord.** A webhook can mention whoever made the request, and SeAT Connector's Discord bot can send them a private message when it's approved, rejected, ready, in a contract or delivered. Both are off until you tick them, and both need SeAT Connector and a member's linked Discord account.
- **Plugin health** tells you what looks set up but won't work: a deleted webhook, a container name that matches nothing, a contract character without a token, or notifications that can never go off. It's sent when the list changes, weekly while something is open, and once when everything is fixed.
- **One message per request**, however many blueprints are in it.
- **Diagnostics is for SeAT admins only**, the accounts with SeAT's Administrator tick, and it's in their menu now. The plugin's own permissions no longer open it, and Help only mentions it to SeAT admins. Testing a webhook is still in Settings too.
- **A Programmes tab in Diagnostics** shows what a programme is missing, how fresh its contracts and jobs are, and keys that were typed wrong.

### ⚙️ Settings

- **Settings has a menu on the left**, like my other plugins, and the address remembers which page you're on.
- **The top permission is called Admin** instead of Administer Blueprint Manager. It's the same permission, so nobody's roles change.
- **Container names show as they are**, double spaces included, since those are why a name matches nothing.

### 📖 Help

- **Everyone reads only what concerns them.** A member sees the library and how to ask for copies. People who handle requests also see contracts, prices, stock and statistics. Setup, permissions and troubleshooting are for the Admin permission.
- **Handling requests has a short start of its own** under Getting Started.
- **Search looks through all of Help**, not only the page that's open.
- **Corrected what no longer matched the plugin**, like graphs and comparisons that Statistics doesn't have, and how to cancel a request.
- **Plugins & Ecosystem.** Help lists every plugin Blueprint Manager works with, what each one adds, and whether this server has it.
- **Container matching is described as it works.** Help and the README promised `*` wildcards and matching that ignores capitals. There were never either: use the Contains and Starts With match types.
- **Help and the README say how to support my work.** I'm an EVE Online Partner, and Help's Overview and the README have my creator code for the EVE Online store.

### 🔗 Manager Core

- **Events carry the request they belong to.** Each blueprint in a request still sends its own event, now with `order_id`.
- **Blueprint Manager announces itself to Manager Core.** With Manager Core 1.2.1 or newer, its Diagnostics shows which version is installed and when it last checked in, and its Watchdog warns if Blueprint Manager stops loading or a link to it breaks. With an older Manager Core nothing is sent.

### 🐛 Fixed

- **Managers can only handle requests of their own corporations.** The list was limited to them, but approving, rejecting, fulfilling and deleting didn't check, so a manager could act on another corporation's request by its number.
- **The Statistics filters work.** Picking a corporation or a period did nothing. The page now opens on all time.
- **Dialogs can't open behind their own backdrop.** With a custom theme that gives the page content a layer of its own, a dialog came up dimmed and took no clicks. Every dialog in the library, requests, settings and statistics now opens above the page. On the themes SeAT ships, nothing looks different.
- **Settings tells you what happened.** Adding, editing or deleting a container configuration, saving the hangar filter and Detect Containers all put their message on the Webhooks tab, out of sight, so a refused change looked like nothing happened. Messages now show at the top right of the page, over an open dialog too, like on the requests page.
- **Dropdown lists open next to their box.** Once the webhook dialog or the new request dialog had scrolled, a role or blueprint list opened a long way from the box you clicked.
- **The X closes Request History.** On the Statistics page it did nothing, and neither did the X on alerts there and on the requests page.
- **Add Config from Detect Containers scrolls.** It opened while Detect Containers was still closing, so the page behind scrolled instead of the dialog, and on a small screen Save could end up out of reach.
- **Stacked originals are all counted.** A stack of five unused BPOs counted as one.
- **Detect Containers is readable on SeAT's default look.** Its list came up white on the dark dialog.

## Version 2.0.0 (*June 2026*): The Ecosystem Era

Blueprint Manager grows up. It still does everything it always did, fully standalone, but it now plugs into the wider plugin suite through **Manager Core**: it publishes its request lifecycle and exposes request stats so other plugins (starting with **HR Manager**) can build on them. This release also brings cross-corporation library sharing, the design-system refresh, the security and correctness hardening, and a new Version Status card.

> **Mental model:** the request ledger stops being a private list and becomes a signal the rest of your tooling can read (who uses the library, what they build, how their requests resolve) without Blueprint Manager ever depending on anything.

### 🎉 What's New

**Manager Core integration (optional, guarded).**
- Publishes `blueprint.request.created` / `.approved` / `.rejected` / `.fulfilled` to the Manager Core EventBus the moment each happens.
- Exposes two PluginBridge capabilities: `blueprint.getCharacterStats(characterId, corporationId)` and `blueprint.getCorpSummary(corporationId)`.
- Every call is `class_exists`-guarded. With no Manager Core installed, the plugin behaves exactly as before.

**HR Manager engagement (when both are installed).** A member's blueprint requests (totals, fulfilled vs rejected, rejection rate, favourite blueprint types) surface on their HR player profile, and a corp-wide "blueprint engagement" card lists the top requesters. An active, fulfilled requester reads as an engaged builder; a high rejection rate is a behaviour flag.

**Main-character request attribution.** Requests and management actions now attribute to your SeAT main character (`users.main_character_id`) rather than whichever alt was linked most recently, so "requested / approved / rejected / fulfilled by" always shows the recognised identity.

**Cross-corporation library sharing (Settings → Library Sharing).** Each corporation chooses who, beyond its own members, can browse its library and submit requests:

| Mode | Who can view and request |
|------|--------------------------|
| Only this corporation | The owning corporation's own members (default) |
| Specific corporations | A searchable allowlist of corporations you choose |
| Alliance | Every corporation in the owning corporation's alliance |
| Everyone | Anyone who can access the plugin |

The default is **private**, matching the previous behaviour. Sharing widens **viewing and requesting only**: request management and statistics always stay with the owning corporation, so opening a library never hands out its request queue. Previously the library and request pages were hard-scoped to your own corporation unless you were a SeAT superuser, regardless of which permissions you held.

### 🎨 Design

- Full design-system refresh: the library, requests, settings, statistics and help pages now wear the shared suite chrome (cards, badges, tables, buttons) for a consistent look across all the managers.
- Modal dialogs (the request form, approve / reject / fulfill and the settings dialogs) keep readable contrast on both the light and dark SeAT themes.

### 🐛 Fixed

- **Discord sender name:** request notifications now post as **Blueprint Manager** instead of inheriting whatever the webhook happens to be named in Discord (such as your SeAT host name).
- **Light-theme readability:** the dark dialog surface previously left dark text unreadable on the light SeAT theme; dialog text, labels and inputs are now pinned to readable colours regardless of the active theme.

### 🔒 Security & Correctness

- **Authorization-scope fix:** accounts with no linked ESI characters no longer inherit all-corporation access. `getUserCorporations()` returns `[]` (no access) for non-admins with no characters; only real SeAT superusers get the all-corp view.
- **Route gating:** the detection-settings endpoints now require `blueprint-manager.settings` instead of any authenticated user.
- **Stored-XSS fix:** request notes, response notes and character/container/blueprint names are HTML-escaped before being injected into modal and table markup.
- **Research activity labels corrected:** activity 3 = TE Research, 4 = ME Research, 5 = Copying (per EVE ESI).
- **`match_type` validation** tightened to the three values the migration enum and matcher actually support (`exact`, `contains`, `starts_with`).

### 📦 New

- **Diagnostic dashboard** at `/blueprint-manager/diagnostic` (admin-only, not in the sidebar): Health Checks, Master Test, System Validation, Settings Health, Data Integrity, a webhook tester, and a per-request Trace that walks a single request through its whole pipeline. Every tab opens with an intro explaining what it does.
- **Version Status card** on Help → Overview: shows installed vs latest Packagist release with an update-available badge, backed by a cached, timeout-guarded `VersionChecker`.
- Help and README brought in line with the suite's documentation standards.

### ⚠️ Breaking Changes

**None.** ✅ The one new table (`blueprint_library_visibility`, for library sharing) is additive and created automatically, and every corporation defaults to **private**, so behaviour is unchanged until you share one. Existing data, requests and webhooks are untouched.

### 🚀 Upgrade

```bash
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml down
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml up -d
```
SeAT pulls the new package, runs the migration, republishes assets and clears caches on restart.

### 📊 Notes

- The EventBus and capability layer only activate when Manager Core is present; the HR Manager surfaces only appear when HR Manager is also installed.
- EventBus events are forward-only (no backfill of requests made before the upgrade); the stat capabilities read the full request history on demand.
- Alliance sharing reads the owning corporation's current alliance from SeAT's synced corporation data, so it follows alliance changes automatically.
- Library sharing never affects the "My Requests" view (always your own characters) or who can approve/reject/fulfill.

---

## Version 1.0.2 (*December 2025*)

### Fixed
- Fixed blueprint requests being submitted with incorrect character
  - Previously, requests were always submitted by the user's most recently added character
  - Users viewing a specific character in SeAT would have requests submitted by a different character
  - This occurred because SeAT v5.x doesn't maintain "selected character" state in session for form submissions

### Added
- **Character Selector**: Added dropdown to request form allowing users to explicitly choose which character submits the request
- Character validation to ensure selected character belongs to the current user
- Translation key for "Requesting Character" label

### Improved
- Request ownership detection now checks all of user's characters instead of just one
- Users can now delete requests made by any of their characters, not just their primary character
- "My Requests" tab now displays requests from all of user's characters

---

## Version 1.0.1 (*December 2025*)

### Fixed
- Fixed blueprints disappearing when put into research (ME/TE research, copying jobs)
- Fixed incorrect relationship name in ResearchProgressService (`blueprintType` → `blueprint`)
- Fixed date type errors by adding Carbon::parse() for date conversions
- Fixed collection merge errors in BlueprintService after map() transformations

### Added
- Research blueprints now appear in library with "In Research" status
- Only blueprints from configured containers are tracked during research
- Blueprints remain visible until delivered in-game, not just until timer ends

### Technical Details
- BlueprintService now queries active industry jobs to include research blueprints
- Uses `blueprint_location_id` to filter only jobs from configured containers
- Converts Eloquent Collections to base Collections before merging to avoid key errors

---

## 🎉 Version 1.0.0 (*December 2025*): Initial Release

### Overview
First public release of Blueprint Manager - a comprehensive blueprint library and request management system for EVE Online corporations using SeAT.

### 📚 Blueprint Library
- **Pattern-Based Organization**: Configure container name patterns with wildcards to automatically categorize blueprints
- **Category System**: Group blueprints by ship class, module type, or any custom categorization
- **Automatic Detection**: Scan corporation containers to quickly discover and configure blueprint locations
- **Multi-Corporation Support**: Manage blueprints across multiple corporations in the same SeAT installation
- **Real-Time Data**: Reads directly from SeAT's synced ESI data for always-current blueprint information
- **Aggregated Views**: See quantity, ME/TE ranges, and available runs for each blueprint type
- **Detail Pages**: Drill down to view individual blueprint copies with full specifications
- **BPO/BPC Support**: Handles both blueprint originals and copies seamlessly

### 📝 Request System
- **Simple Request Creation**: Members can request blueprints with specified quantity and runs
- **Request Workflow**: Complete lifecycle from submission through approval/rejection to fulfillment
- **Request States**: 
  - Pending (yellow) - Awaiting manager review
  - Approved (green) - Accepted, awaiting delivery
  - Rejected (red) - Declined with reason
  - Fulfilled (purple) - Completed and delivered
- **Request Notes**: Add context when requesting or responding to requests
- **Self-Service Management**: Users can delete their own pending/rejected requests
- **Request History**: Complete audit trail of all requests with filtering by state and character
- **Manager Dashboard**: Centralized view for processing all corporation requests

### 🔔 Discord & Slack Notifications
- **Webhook Integration**: Rich embed notifications for Discord and Slack
- **Event Types**:
  - New Request (Green) - When members submit requests
  - Request Approved (Green) - When managers accept requests  
  - Request Rejected (Red) - When requests are declined
  - Request Fulfilled (Blue) - When blueprints are delivered
- **Clean Formatting**: Minimal emoji design for professional appearance
- **Per-Event Configuration**: Enable/disable notifications for each event type individually
- **Corporation Filtering**: Send notifications only for specific corporations
- **Test Functionality**: Verify webhook configuration before going live
- **Multiple Webhooks**: Support for multiple webhooks with independent configurations

### 📊 Statistics & Analytics
- **Overall Metrics**: 
  - Total request count
  - Approval rate percentage
  - Fulfillment rate percentage  
  - Average processing time
  - Pending request count
- **Time Series Analysis**: Visualize request trends over 7, 30, and 90 days
- **Character Statistics**: Track most active requesters with request counts and outcomes
- **Blueprint Popularity**: Identify most-requested blueprints with fulfillment rates
- **Corporation Comparison**: Compare request activity across multiple corporations
- **Interactive Charts**: Visual graphs for trend analysis
- **Character Detail Views**: Click through to see individual member request history

### ⚙️ Configuration & Settings
- **Container Configuration**:
  - Add/edit/delete container patterns
  - Wildcard matching with `*` operator
  - Display category customization
  - Enable/disable individual configurations
  - Corporation-specific filters
- **Container Detection**:
  - Automatic scanning of corporation containers
  - Hangar division filtering  
  - One-click configuration creation
  - Station grouping
- **Webhook Management**:
  - Add/edit/delete webhook configurations
  - Event type selection
  - Corporation filters
  - Test button for verification
  - Support for Discord and Slack
- **Detection Settings**: Configure which hangar divisions to scan per corporation

### 🔐 Permission System
Four distinct permission levels:
- **View Library**: Browse available blueprints in the library
- **Create Requests**: Submit blueprint requests and view own requests
- **Manage Requests**: Approve, reject, fulfill all requests and access statistics
- **Settings**: Configure container patterns, webhooks, and system settings

### 🎨 User Interface
- **Dark Theme Optimized**: Designed to match SeAT 5.x dark theme aesthetics
- **Responsive Design**: Works on desktop, tablet, and mobile
- **Clean Layout**: Modern card-based interface with intuitive navigation
- **Color-Coded Status**: Visual badges for quick status identification
- **Search & Filtering**: Find blueprints and requests quickly
- **Sortable Tables**: Click column headers to sort data
- **Detail Modals**: In-page popups for request management
- **Category Navigation**: Filter library by configured categories

### 📖 Documentation
- **Complete Help System**: In-app documentation with 10 major sections
- **12 FAQ Entries**: Common questions and answers
- **Troubleshooting Guides**: Step-by-step solutions for common issues
- **Searchable Documentation**: Quick search functionality
- **Feature Descriptions**: Detailed explanation of all capabilities
- **Configuration Examples**: Real-world setup scenarios
- **Permission Guide**: Role-based access configuration

### 🔧 Technical Features
- **ESI Integration**: Reads from SeAT's synchronized asset and blueprint data
- **Auto-Sync**: Updates automatically when SeAT syncs with EVE ESI
- **Database Migrations**: Clean installation with automatic schema setup
- **Laravel 10 Compatible**: Built on modern Laravel framework
- **SeAT 5.x Compatible**: Designed for SeAT 5.0 and above
- **RESTful API**: AJAX-powered interface for smooth user experience
- **Efficient Queries**: Optimized database access patterns
- **Relationship Loading**: Eager loading for performance

### 📦 Installation
Simple two-command installation:
```bash
composer require mattfalahe/blueprint-manager
php artisan migrate
```

Automatic setup includes:
- Database table creation
- Permission registration
- Navigation menu items
- Default configuration

### 🚀 First Release Features
This initial release provides a complete, production-ready system for:
- Organizing corporation blueprint libraries
- Managing member blueprint requests
- Tracking request statistics and trends
- Notifying teams via Discord/Slack
- Configuring access permissions

---

## Future Roadmap

Potential features for future releases:
- Export functionality for statistics data
- Advanced search with multiple filters
- Blueprint reservation system
- Request priority levels
- Email notification support
- API endpoints for external integration
- Custom fields for requests
- Approval workflows with multiple reviewers

---

## Contributing

Found a bug or have a feature request? Please create an issue on [GitHub](https://github.com/MattFalahe/blueprint-manager/issues).

## Support

- **Documentation**: In-app help system with comprehensive guides
- **Issues**: [GitHub Issue Tracker](https://github.com/MattFalahe/blueprint-manager/issues)
- **Source Code**: [GitHub Repository](https://github.com/MattFalahe/blueprint-manager)

---

**Thank you for using Blueprint Manager!**

*Developed by Matt Falahe for the EVE Online community*
