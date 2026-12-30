# Blueprint Manager for SeAT

[![Latest Version](https://img.shields.io/packagist/v/mattfalahe/blueprint-manager.svg?style=flat-square)](https://packagist.org/packages/mattfalahe/blueprint-manager)
[![License](https://img.shields.io/badge/license-GPL--2.0-blue.svg?style=flat-square)](LICENSE)
[![SeAT](https://img.shields.io/badge/SeAT-5.x-blue.svg?style=flat-square)](https://github.com/eveseat/seat)

A comprehensive blueprint library and request management system for EVE Online corporations using SeAT. Organize your corporation's blueprints, manage member requests, track statistics, and receive Discord/Slack notifications for seamless blueprint distribution.

## What's New in v2.0.0: The Ecosystem Era

Blueprint Manager still runs perfectly on its own, but it now plugs into the wider plugin suite through **[Manager Core](https://github.com/MattFalahe/Manager-Core)**:

- **Manager Core integration (optional, guarded).** Publishes the request lifecycle (`blueprint.request.created` / `.approved` / `.rejected` / `.fulfilled`) to the Manager Core EventBus, and exposes `blueprint.getCharacterStats` / `blueprint.getCorpSummary` through the PluginBridge. Every call is `class_exists`-guarded, so nothing changes when Manager Core is absent.
- **HR Manager engagement.** With [HR Manager](https://github.com/MattFalahe/HR-Manager) installed, a member's blueprint requests (totals, fulfilled vs rejected, favourite types) surface on their HR profile plus a corp-wide engagement card.
- **Main-character attribution.** Requests and management actions attribute to your SeAT main character, not whichever alt was linked most recently.
- **Design-system refresh** to match the rest of the suite, plus a **Version Status** card in the help page that tells you when an update is available.
- **Security & correctness hardening** (authorization scope, route gating, stored-XSS escaping, research activity-ID labels).

See the [CHANGELOG](CHANGELOG.MD) for the full list. **No database migrations; standalone behaviour is unchanged.**

## Features

### 📚 Blueprint Library
- **Two Ways to Browse**: Your own shelves, filled from container names, or EVE's blueprint tree
- **Whole Hangar Divisions**: Show every copy in the divisions you pick, with free stock at a glance
- **Custom Categories**: Group blueprints by ship class, module type, or any custom system
- **Automatic Detection**: Scan corporation containers to quickly discover and configure blueprint locations
- **Multi-Corporation Support**: Configure and manage the blueprint libraries of multiple corporations from one place
- **Cross-Corporation Sharing**: Open a corporation's library to specific corporations, its alliance, or everyone (defaults to private; request management always stays with the owning corporation)
- **Real-Time Data**: Automatically syncs with SeAT's ESI updates

### 📝 Request System
- **Simple Request Creation**: Members request blueprints with specified quantity and runs
- **Complete Workflow**: Pending → Approved → Rejected → Fulfilled states
- **Request Management**: Approve, reject, and fulfill requests with notes
- **Self-Service**: Users can delete their own pending/rejected requests
- **Public Shop** (optional): A page where anyone can order the copies you pick, no SeAT account needed. The character or corporation they order for is checked with EVE, and every order waits for a manager's approval
- **Request History**: Complete audit trail with filtering and search

### 🔔 Discord & Slack Notifications
- **Webhook Integration**: Rich embed notifications for request events
- **Event Types**: New requests, approvals, rejections, and fulfillments
- **Per-Event Configuration**: Enable/disable notifications individually
- **Requester Pings** (optional, with SeAT Connector): A webhook can mention whoever made the request, and SeAT Connector's Discord bot can tell them in private when it's approved, rejected, ready, in a contract or delivered
- **Corporation Filtering**: Target notifications to specific corporations
- **Clean Formatting**: Professional, minimal emoji design
- **Test Function**: Verify webhook configuration

### 📊 Statistics & Analytics
- **Overall Metrics**: Requests and where they stand, copies delivered, ISK quoted and delivered, and the typical wait
- **Filters**: One corporation or all of them, over 7, 30 or 90 days or all time
- **Character Statistics**: Track most active requesters
- **Blueprint Popularity**: Identify most-requested blueprints
- **Price Classes**: See which ones members ask for most

### ⚙️ Configuration & Settings
- **Container Configuration**: Define patterns to organize blueprint library
- **Container Detection**: Automatically scan and suggest configurations
- **Webhook Management**: Configure multiple Discord/Slack webhooks
- **Library Hangar Divisions**: Choose which hangar divisions each library shows
- **Library Sharing**: Choose who can view and request from each corporation's library (private, specific corporations, alliance, or everyone)

### 🔐 Permission System
- **View Blueprint Manager**: Browse available blueprints
- **Request Blueprints**: Submit blueprint requests
- **Manage Blueprint Requests**: Handle requests, stock and statistics for the holder's own corporations
- **Admin**: Containers, sharing, webhooks and programmes
- **Named on a programme**: Managers and viewers of a single programme only need View Blueprint Manager

## Installation

```bash
composer require mattfalahe/blueprint-manager
php artisan migrate
```

That's it! The plugin will automatically:
- Create database tables
- Register permissions
- Set up navigation menu items
- Begin tracking blueprints on next SeAT sync

## Usage

### Getting Started

1. **Configure Container Patterns** (Settings page)
   - Tick the hangar divisions the library should show
   - Add configurations matching your container names (e.g., Contains `Capital`, Starts With `T2`)
   - Use "Detect Containers" to automatically scan your corporation
   - Assign display categories for organization

2. **Set Up Notifications** (Optional)
   - Create Discord/Slack webhooks
   - Configure which events to notify
   - Test webhook to verify connectivity

3. **Configure Permissions**
   - Assign Blueprint Manager permissions to corporation roles in SeAT
   - At minimum, members need "View Blueprint Manager" and "Request Blueprints"
   - Managers need "Manage Blueprint Requests" for processing

### Blueprint Library

Access the library from the SeAT sidebar. The main page shows:
- Your own corporation's library first, with a switcher to the others you can see
- Tiles for your shelves, or for EVE's blueprint tree
- ME, TE, runs, free stock and the estimated price of each blueprint, or that it's free, and running copy and research jobs
- Every ME, TE and runs combination in stock when you click a blueprint

### Request System

**For members:**
1. Open a blueprint in the library and add copies to your basket. They're held for you while you pick the rest
2. Nothing free? Order copies of originals the library shows, with the runs you need, and see the longest it can take
3. Building something? **Add everything needed to build it** works out every component blueprint and its runs from the ME you expect, and puts them all in the basket
4. Pick where to collect or have it delivered, add a note and send the whole basket as one request
5. Follow it on the Requests page until the contract is out

**For managers:**
1. Approve or reject a request, or single blueprints in it
2. Start the copy jobs. Matching ones are linked to the request by themselves
3. Make the contract with the key, name and price the request shows
4. The request is marked delivered once the contract is accepted, and you're told if something in it doesn't match

### Programmes & Prices

One programme per corporation, all in one list where you can stop one and start it again with its history: who runs it, who the contracts come from, whether copies cost something, price classes on EVE's blueprint tree, prices for single blueprints, ME and TE percentages, pickup and delivery places, a public shop, and which private messages requesters get. Without a programme, requests still work and copies are free.

### Stock

Originals, free copies, copies set aside and copies being made for every blueprint, with minimums that can warn on Discord, a list of originals you don't own, and CSV export.

### Statistics

For one corporation or all of them, over the period you pick:
- Requests, copies delivered, ISK and the typical wait
- The most active requesters, with their history
- The most requested blueprints and price classes

## Data Synchronization

Blueprint Manager reads directly from SeAT's asset and blueprint tables, which sync automatically with EVE's ESI API. This means:

✅ **New blueprints** added in-game appear after SeAT's next sync  
✅ **Research changes** (ME/TE) update automatically  
✅ **Location changes** reflect when assets sync  
✅ **No manual sync needed** - completely automatic

## Help & Documentation

Help is in the plugin, at `Blueprint Manager → Help & Documentation`. Everyone reads only what concerns them: a member gets the library and requests, someone who handles requests also gets contracts, prices, stock and statistics, and the Admin permission adds setup, permissions and troubleshooting.

## Screenshots

*Coming soon - check the Wiki*

## Requirements

- SeAT 5.x
- PHP 8.1+
- Laravel 10+
- Active ESI token with asset and blueprint scopes

## Permissions

Configure in SeAT's role management:

- `blueprint-manager.view` - View blueprint library
- `blueprint-manager.request` - Create and view own requests
- `blueprint-manager.manage_requests` - Process requests and view statistics
- `blueprint-manager.settings` (Admin) - Settings, library sharing, webhooks, and every corporation's programme and stock

Diagnostics is for SeAT admins only, the accounts with SeAT's Administrator tick. No permission opens it.

## Support

- **Documentation**: In-app help system (`Blueprint Manager → Help`)
- **Issues**: [GitHub Issue Tracker](https://github.com/MattFalahe/blueprint-manager/issues)
- **Discord**: [Join the SeAT community](https://discord.gg/azquy29nqs)
- **Email**: mattfalahe@gmail.com
- **Source**: [GitHub Repository](https://github.com/MattFalahe/blueprint-manager)
- **Changelog**: [CHANGELOG.MD](CHANGELOG.MD)
- **Support my work**: I'm an EVE Online Partner. If you buy something in the [EVE Online store](https://store.eveonline.com/), enter my creator code `MATTFALAHE` at checkout. It costs you nothing extra and supports my plugins.

## Contributing

Found a bug or have a feature request? Please create an issue on GitHub!

## License

This plugin is licensed under the [GPL-2.0 License](LICENSE).

## Credits

Developed by **Matt Falahe** for the EVE Online community.

Built for SeAT (Simple EVE API Tool) by [eveseat.github.io](https://eveseat.github.io/)

## The Plugin Suite

Blueprint Manager is part of a family of SeAT plugins that interoperate through Manager Core:

- **[Manager Core](https://github.com/MattFalahe/Manager-Core)** - Optional ecosystem hub: pricing, EventBus, PluginBridge, shared SDE and ESI services
- **[HR Manager](https://github.com/MattFalahe/HR-Manager)** - Recruitment funnel and director assessment / retention (consumes Blueprint Manager engagement data)
- **[Mining Manager](https://github.com/MattFalahe/Mining-Manager)** - Mining tax, ledger, moon extraction and theft detection
- **[Structure Manager](https://github.com/MattFalahe/Structure-Manager)** - Fuel tracking, timers and alerts for Upwell structures and POSes
- **[Corp Wallet Manager](https://github.com/MattFalahe/Corp-Wallet-Manager)** - Corporation wallet analytics and predictions
- **[Buyback Manager](https://github.com/MattFalahe/Buyback-Manager)** - Corp buyback program: appraise, offer, contract
- **[SeAT Broadcast](https://github.com/MattFalahe/SeAT-Discord-Pings)** - Discord broadcasts, fleet calendar and FC opportunities

---

**Happy blueprint managing! o7**

