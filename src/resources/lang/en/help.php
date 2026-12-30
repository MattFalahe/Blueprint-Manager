<?php

return [
    // Navigation
    'help_documentation' => 'Help & Documentation',
    'search_placeholder' => 'Search documentation...',
    'search_nothing' => 'Nothing found. Try another word.',
    'overview' => 'Overview',
    'getting_started' => 'Getting Started',
    'features' => 'Features',
    'library' => 'Blueprint Library',
    'requests' => 'Request System',
    'statistics' => 'Statistics',
    'settings' => 'Settings',
    'permissions' => 'Permissions',
    'faq' => 'FAQ',
    'troubleshooting' => 'Troubleshooting',

    // Plugin Information
    'plugin_info_title' => 'Plugin Information',
    'version' => 'Version',
    'license' => 'License',
    'author' => 'Author',
    'github_repo' => 'GitHub Repository',
    'report_issues' => 'Report Issues',
    'changelog' => 'Full Changelog',
    'readme' => 'README',
    'partner_title' => 'Support my work',
    'partner_desc' => 'I\'m an EVE Online Partner. Blueprint Manager is free and stays free, but if you want to support my work on it and the other plugins, enter my creator code at checkout when you buy something in the <a href="https://store.eveonline.com/" target="_blank" rel="noopener">EVE Online store</a>. It costs you nothing extra.',
    'partner_copy' => 'Copy',
    'partner_copied' => 'Copied',
    'partner_case' => 'Capitals or not, either works.',
    'support_project' => 'Support the Project',
    'support_list' => '<ul style="margin-top: 10px; margin-bottom: 0;">
        <li>⭐ Star the GitHub repository</li>
        <li>🐛 Report bugs and issues</li>
        <li>💡 Suggest new features</li>
        <li>🔧 Contributing code improvements</li>
        <li>🌟 Share with other SeAT users</li>
    </ul>',

    // Overview Section
    'welcome_title' => 'Welcome to Blueprint Manager',
    'welcome_desc' => 'Your comprehensive blueprint library and request management system for EVE Online corporations using SeAT.',
    
    'what_is_title' => 'What is Blueprint Manager?',
    'what_is_desc' => 'Blueprint Manager is a comprehensive blueprint library and request management system for EVE Online corporations using SeAT. It provides powerful tools for organizing, tracking, and managing blueprint copies within your corporation.',
    
    'key_benefit' => 'Key Benefits',
    'key_benefit_desc' => 'Centralized blueprint library, automated request workflow, Discord/Slack notifications, and comprehensive statistics tracking.',

    'core_features' => 'Core Features',
    
    // Quick Links
    'quick_links' => 'Quick Links',
    'view_library' => 'View Library',
    'view_requests' => 'View Requests',
    'view_statistics' => 'View Statistics',
    
    // Core Feature Cards
    'feature_library_title' => 'Blueprint Library',
    'feature_library_desc' => 'Browse every blueprint copy by your own shelves or by EVE\'s blueprint tree, with free stock at a glance',
    
    'feature_requests_title' => 'Request System',
    'feature_requests_desc' => 'Members fill a basket and send it as one request, and follow it until it\'s delivered',
    
    'feature_notifications_title' => 'Notifications',
    'feature_notifications_desc' => 'Discord/Slack webhooks for requests, contracts and low stock',
    
    'feature_statistics_title' => 'Statistics',
    'feature_statistics_desc' => 'Requests, copies delivered, ISK and the most wanted blueprints',
    
    'feature_autosync_title' => 'Auto-Sync',
    'feature_autosync_desc' => 'Automatically updates from SeAT\'s ESI data sync',
    
    'feature_permissions_title' => 'Permissions',
    'feature_permissions_desc' => 'Flexible role-based access control system',

    // Quick Start Guide
    'quick_start_title' => 'Quick Start Guide',
    'quick_start_step1' => 'Name your blueprint containers in-game and let SeAT sync your assets',
    'quick_start_step2' => 'In Settings, pick the hangar divisions the library shows, and give your containers a shelf',
    'quick_start_step3' => 'Set up Discord/Slack webhooks for notifications (optional)',
    'quick_start_step4' => 'Configure permissions for your corporation members',
    'quick_start_step5' => 'Start using the Blueprint Library and Request System!',
    
    'quick_start_note' => 'Note',
    'quick_start_note_desc' => 'Blueprint data automatically syncs from SeAT\'s regular ESI updates. New blueprints and research changes appear after SeAT\'s next sync cycle.',

    // Getting Started Section
    'getting_started_intro' => 'Getting Your Library Working',
    'getting_started_intro_desc' => 'Blueprint Manager is already installed and active (that is why you can read this), it just needs a little configuration before your blueprints show up. The plugin does not pull data itself: it reads the corporation assets and blueprints SeAT already syncs. So the essentials are (1) name your blueprint containers in-game, (2) let SeAT sync, then (3) tell Blueprint Manager which containers to read, over in Settings. The steps below walk you through it.',

    'initial_config' => 'Basic Configuration',
    
    'config_step1' => '1. Configure Container Patterns',
    'config_step1_desc' => 'Go to <strong>Settings</strong> and choose what the library shows. Tick the hangar divisions whose copies belong in it, then give your containers a shelf:',
    'config_step1_pattern' => '<strong>Container Name:</strong> The whole name, its start, or any part of it, depending on the match type (e.g., "Cap" with <em>Contains</em> matches "Capital BPCs")',
    'config_step1_category' => '<strong>Display Category:</strong> The shelf its blueprints go on (e.g., "Capital Ships")',
    'config_step1_filter' => '<strong>Corporation:</strong> Whose containers the configuration is for',
    'config_tip' => 'Tip',
    'config_tip_desc' => 'Use the "Detect Containers" button to scan your corporation\'s existing containers and quickly add them.',

    'config_step2' => '2. Set Up Notifications (Optional)',
    'config_step2_desc' => 'Configure Discord or Slack webhooks to receive notifications for:',
    'config_step2_event1' => 'New blueprint requests',
    'config_step2_event2' => 'Request approvals',
    'config_step2_event3' => 'Request rejections',
    'config_step2_event4' => 'Request fulfillments',

    'config_step3' => '3. Configure Permissions',
    'config_step3_desc' => 'Assign permissions to your corporation roles:',
    'config_step3_perm1' => '<strong>View Blueprint Manager:</strong> Browse available blueprints',
    'config_step3_perm2' => '<strong>Request Blueprints:</strong> Submit blueprint requests',
    'config_step3_perm3' => '<strong>Manage Blueprint Requests:</strong> Approve/reject/fulfill requests',
    'config_step3_perm4' => '<strong>Admin:</strong> Configure containers, sharing, webhooks and programmes',

    'first_steps' => 'First Steps',
    'first_steps_step1' => '<strong>Organize Your Blueprints</strong>',
    'first_steps_step1_desc' => 'Name your in-game containers descriptively (e.g., "Frigates BPC", "Modules - T2", "Capital Ships")',
    'first_steps_step2' => '<strong>Wait for SeAT Sync</strong>',
    'first_steps_step2_desc' => 'SeAT automatically syncs asset and blueprint data. This typically happens every 15-60 minutes.',
    'first_steps_step3' => '<strong>Configure Container Patterns</strong>',
    'first_steps_step3_desc' => 'In Settings, add configurations matching your container names to create your shelves',
    'first_steps_step4' => '<strong>Test the System</strong>',
    'first_steps_step4_desc' => 'Create a test request and approve/reject it to verify notifications work',

    'handling_start' => [
        'title' => 'If You Handle Requests',
        'intro' => 'Members send their requests to you. From the first look to the contract it goes like this:',
        'steps' => [
            '<strong>Open Requests</strong> and pick <strong>Everyone\'s</strong>. It lists the open ones, and the <strong>To check</strong> filter shows contracts that need a look.',
            '<strong>Look at the price.</strong> It comes from your corporation\'s programme, and says free if copies cost nothing. If it says on request, no price covers the blueprint, so agree it with the member.',
            '<strong>Approve it.</strong> Copies from stock are already set aside. For the rest, start the copy jobs.',
            '<strong>Make the contract</strong> once it says Ready to contract. The request shows who it goes to, for how much, and the key for the description.',
            '<strong>Leave the rest to the plugin.</strong> It finds the contract by its key and marks the request delivered when it\'s accepted.',
        ],
        'more' => 'More about each step is under <a href="#requests" data-goto="requests">Request System</a>, and what runs low is on the <a href="#stock" data-goto="stock">Stock</a> page.',
    ],

    // Features Section
    'features_complete' => 'Complete Feature List',
    
    'blueprint_organization' => 'Blueprint Organization',
    'feat_org_1' => '<strong>Your Own Shelves:</strong> Match containers by their exact name, its start, or any part of it',
    'feat_org_2' => '<strong>Custom Categories:</strong> Group blueprints by ship class, module type, or any system you prefer',
    'feat_org_3' => '<strong>Whole Divisions:</strong> Show every copy in the hangar divisions you pick, sorted or not',
    'feat_org_4' => '<strong>Multi-Corporation Support:</strong> Manage blueprints across multiple corporations',
    'feat_org_5' => '<strong>Real-Time Data:</strong> Always shows current blueprint data from SeAT',

    'request_management' => 'Request Management',
    'feat_req_1' => '<strong>One Basket, One Request:</strong> Add copies from the library and send them together <span class="badge badge-success">NEW</span>',
    'feat_req_2' => '<strong>Held for You:</strong> Copies in a basket or a sent request can\'t be taken by someone else <span class="badge badge-success">NEW</span>',
    'feat_req_3' => '<strong>Order Copies:</strong> Ask for copies of an original the library shows, with the runs you need, and see how long they can take <span class="badge badge-success">NEW</span>',
    'feat_req_4' => '<strong>Prices and Delivery:</strong> Copies are free, or the library shows an estimated price for each blueprint. Copies are picked up or delivered at places you set, with a fee for hauling <span class="badge badge-success">NEW</span>',
    'feat_req_5' => '<strong>Contract Checks:</strong> The contract is found by the request\'s key, checked, and marks the request delivered <span class="badge badge-success">NEW</span>',
    'feat_req_6' => '<strong>Build Lists:</strong> Add a blueprint together with every component blueprint it takes to build it, with the runs worked out from the ME you expect <span class="badge badge-success">NEW</span>',
    'feat_req_7' => '<strong>Public Shop:</strong> A corporation can sell or hand out picked copies on a page that needs no SeAT account <span class="badge badge-success">NEW</span>',

    'notifications_features' => 'Notifications',
    'feat_notif_1' => '<strong>Rich Embeds:</strong> Color-coded Discord/Slack messages',
    'feat_notif_2' => '<strong>Per-Event Configuration:</strong> Nine events, each with its own switch and role, from a new request to stock running low',
    'feat_notif_3' => '<strong>Corporation Filtering:</strong> Send notifications only for specific corporations',
    'feat_notif_4' => '<strong>Test Function:</strong> Verify webhook configuration before going live',
    'feat_notif_5' => '<strong>Clean Formatting:</strong> Minimal emojis, easy to scan',

    'statistics_analytics' => 'Statistics & Analytics',
    'feat_stats_1' => '<strong>Overall Metrics:</strong> Requests, copies delivered, ISK quoted and delivered, and the typical wait',
    'feat_stats_2' => '<strong>Character Statistics:</strong> Track most active requesters',
    'feat_stats_3' => '<strong>Blueprint Popularity:</strong> See which blueprints are requested most',
    'feat_stats_4' => '<strong>Price Classes:</strong> See which ones members ask for most',
    'feat_stats_5' => '<strong>Filters:</strong> Look at one corporation, or the last 7, 30 or 90 days',

    'search_filtering' => 'Search & Filtering',
    'feat_search_1' => '<strong>Two Ways to Browse:</strong> Open a shelf, or walk down EVE\'s blueprint tree',
    'feat_search_2' => '<strong>Text Search:</strong> Find a blueprint by name, anywhere in the library',
    'feat_search_3' => '<strong>Stock Page:</strong> Originals, free copies, minimums and the originals you don\'t own, with CSV export <span class="badge badge-success">NEW</span>',
    'feat_search_4' => '<strong>Detail Lines:</strong> Click a blueprint to see every ME, TE and runs combination in stock, and its running jobs',

    // Blueprint Library Section
    'library_guide' => 'Blueprint Library Guide',
    'library_overview' => 'Overview',
    'library_overview_desc' => 'The Blueprint Library opens on your own corporation, with one line per blueprint: its shelf, ME, TE, runs and what is free to take. If you can see more than one library, switch between them at the top right. The page remembers your choice.',

    'viewing_blueprints' => 'Viewing Blueprints',
    'viewing_bp_1' => '<strong>Our shelves:</strong> One tile per category set up in Settings. Copies outside any configured container are under Unsorted.',
    'viewing_bp_2' => '<strong>Blueprint tree:</strong> The same groups as the in-game market. Copies that are not sold on the market, like most Tech II, sit next to the blueprints they belong with. The Stock column shows:',
    'viewing_bp_2_1' => 'Available: copies free to take',
    'viewing_bp_2_2' => 'In a job: copies being used right now',
    'viewing_bp_2_3' => 'Original: the corporation holds the BPO',
    'viewing_bp_2_4' => 'Copying: a copy job is running, with the time left',
    'viewing_bp_2_5' => 'Researching: the original is in an ME or TE job',
    'viewing_bp_3' => '<strong>Search:</strong> Looks through the whole library, whichever shelf or branch you are in',

    'blueprint_details' => 'Blueprint Details',
    'blueprint_details_desc' => 'Click a blueprint to open it. Copies that are alike share a line, which shows:',
    'bp_detail_1' => '<strong>Container:</strong> Where they are',
    'bp_detail_2' => '<strong>Material Efficiency:</strong> ME level (0-10)',
    'bp_detail_3' => '<strong>Time Efficiency:</strong> TE level (0-20)',
    'bp_detail_4' => '<strong>Runs:</strong> Number of runs on each copy',
    'bp_detail_5' => '<strong>Stock:</strong> How many are free and how many are in a job. Running research and copy jobs are listed underneath.',
    'bp_detail_6' => '<strong>Price:</strong> What a copy is estimated to cost, or that it\'s free. In the list, <strong>Est. price</strong> is the range over the copies in stock. It says on request where no price covers the blueprint.',
    
    'auto_update' => 'Auto-Update',
    'auto_update_desc' => 'Blueprint data automatically updates when SeAT syncs with ESI. New blueprints, research changes, and moved items appear after the next sync.',

    'organizing_library' => 'Organizing Your Library',
    'container_naming' => 'Container Naming Best Practices',
    'container_naming_desc' => 'For best results, use descriptive container names in-game:',
    
    'good_examples' => 'Good Examples',
    'good_example_1' => '• "Frigates - T1 BPC"',
    'good_example_2' => '• "Capital Ships - Carriers"',
    'good_example_3' => '• "Modules - T2 Guns"',
    'good_example_4' => '• "Ammo - All Types"',
    'good_example_5' => '• "Industrial - Mining"',

    'pattern_matching' => 'Match Types',
    'pattern_matching_desc' => 'One configuration can cover several containers. Names are matched exactly as written, capitals included, and * has no special meaning:',
    'pattern_ex_1' => '<strong>Exact Match:</strong> "Frigates BPC" matches only "Frigates BPC"',
    'pattern_ex_2' => '<strong>Contains:</strong> "Capital" matches "Capital BPOs", "My Capital Ships"',
    'pattern_ex_3' => '<strong>Starts With:</strong> "T2" matches "T2 Ships", "T2 Modules", but not "Old T2"',
    
    'pattern_priority' => 'Pattern Priority',
    'pattern_priority_desc' => 'If a container matches several configurations, the one with the highest priority is used. If only switched-off configurations match, the container stays out of the library, even inside a division you picked.',

    // Statistics Section
    'statistics_analytics_title' => 'Statistics & Analytics',
    'statistics_help' => [
        'intro' => 'Pick a corporation and a period at the top. The page then shows:',
        'lines' => [
            '<strong>Requests:</strong> How many there were, from how many characters, and where they stand: pending, approved, fulfilled or rejected',
            '<strong>What went out:</strong> Copies delivered, ISK quoted and delivered, and the typical wait. Half the requests were quicker than that',
            '<strong>Price classes:</strong> The ones asked for most, if the corporation has a programme',
            '<strong>Characters:</strong> Who asks most, how often they\'re rejected, and their history when you open them. Unusual numbers are marked under Indicators',
            '<strong>Blueprints:</strong> Which ones are asked for most, and by how many people',
        ],
    ],

    'use_cases' => 'Use Cases',
    'use_cases_desc' => 'Statistics help identify popular blueprints to keep in stock, track member activity, and measure manager responsiveness.',

    // Settings Section
    'settings_configuration' => 'Settings Configuration',
    'container_configurations' => 'Container Configurations',
    'container_config_desc' => 'Define how blueprints are organized in your library:',
    
    'adding_pattern' => 'Adding a Container Pattern',
    'add_pattern_1' => 'Click <strong>"Add Configuration"</strong>',
    'add_pattern_2' => 'Enter the <strong>Container Name</strong> and pick how it should match',
    'add_pattern_3' => 'Set the <strong>Display Category</strong> (e.g., "Capital Ships")',
    'add_pattern_4' => 'Select the corporation',
    'add_pattern_5' => 'Enable/disable the configuration',
    'add_pattern_6' => 'Save',

    'container_detection' => 'Container Detection',
    'detection_desc' => 'Automatically scan for blueprint containers:',
    'detect_1' => 'Select a corporation',
    'detect_2' => 'Tick hangar divisions to scan only those',
    'detect_3' => 'Click <strong>"Detect Containers"</strong>',
    'detect_4' => 'Review detected containers',
    'detect_5' => 'Click containers to add them as configurations',
    
    'time_saver' => 'Time Saver',
    'time_saver_desc' => 'Detection scans all your corporation\'s containers and suggests configurations based on actual blueprint locations.',

    'webhook_configuration' => 'Webhook Configuration',
    'webhook_desc' => 'Set up Discord or Slack notifications:',
    
    'creating_webhook' => 'Creating a Webhook',
    'webhook_1' => 'In Discord/Slack, create a webhook URL',
    'webhook_2' => 'Click <strong>"Add Webhook"</strong> in Blueprint Manager settings',
    'webhook_3' => 'Give it a descriptive name (e.g., "Production Discord Channel")',
    'webhook_4' => 'Paste the webhook URL',
    'webhook_5' => 'Select which events to notify:',
    'webhook_5_1' => 'New requests created',
    'webhook_5_2' => 'Requests approved',
    'webhook_5_3' => 'Requests rejected',
    'webhook_5_4' => 'Requests fulfilled',
    'webhook_6' => 'Optionally filter by corporation',
    'webhook_7' => 'Save and click <strong>"Test"</strong> to verify',
    
    'security_warning' => 'Security',
    'security_desc' => 'Never share webhook URLs publicly. Anyone with the URL can post to your channel.',

    'detection_settings' => 'Library Hangar Divisions',
    'detection_settings_desc' => 'Choose, per corporation, which hangar divisions the library shows:',
    'detect_setting_1' => '<strong>Ticked divisions:</strong> Every copy in them shows, to everyone who can see the library',
    'detect_setting_2' => '<strong>Originals:</strong> Only show from a container with a configuration, never because of a division',
    'detect_setting_3' => '<strong>None ticked:</strong> Only containers with a configuration show, and Detect Containers scans every division',

    'sharing_heading' => 'Library Sharing',
    'sharing_desc' => 'By default, each corporation\'s blueprint library is private to its own members. Library Sharing lets a corporation open its library to others for viewing and requesting.',
    'sharing_modes_intro' => 'Open <strong>Settings → Library Sharing</strong>, pick the corporation whose library you want to control, then choose who can see it:',
    'sharing_mode_corp' => '<strong>Only this corporation (default):</strong> Private. Only the corporation\'s own members see its library.',
    'sharing_mode_corporations' => '<strong>Specific corporations:</strong> Pick an allowlist of corporations that may view and request.',
    'sharing_mode_alliance' => '<strong>Alliance:</strong> Every corporation in this corporation\'s current alliance may view and request.',
    'sharing_mode_all' => '<strong>Everyone:</strong> Anyone who can access the plugin may view and request.',
    'sharing_save' => 'Choose a mode (and the corporations, for the allowlist), then click Save. The change takes effect immediately.',
    'sharing_boundary' => 'Important',
    'sharing_boundary_desc' => 'Sharing grants viewing and requesting only. Approving, rejecting and fulfilling requests, and the statistics, always stay with the owning corporation, so opening a library never hands out its request queue.',

    // Permissions Section
    'permission_system' => 'Permission System',
    'available_permissions' => 'Available Permissions',
    
    'perm_view' => 'View Blueprint Manager',
    'perm_view_access' => '<strong>Access:</strong> Blueprint Library page',
    'perm_view_purpose' => '<strong>Purpose:</strong> Browse available blueprints',
    'perm_view_recommended' => '<strong>Recommended For:</strong> All corporation members',

    'perm_request' => 'Request Blueprints',
    'perm_request_access' => '<strong>Access:</strong> Request creation and viewing own requests',
    'perm_request_purpose' => '<strong>Purpose:</strong> Submit blueprint requests',
    'perm_request_recommended' => '<strong>Recommended For:</strong> Active members, builders, market traders',

    'perm_manage' => 'Manage Blueprint Requests',
    'perm_manage_access' => '<strong>Access:</strong> Approve, reject, and fulfill all requests',
    'perm_manage_purpose' => '<strong>Purpose:</strong> Process blueprint requests and view statistics',
    'perm_manage_recommended' => '<strong>Recommended For:</strong> Directors, blueprint librarians, managers',

    'perm_settings' => 'Admin',
    'perm_settings_access' => '<strong>Access:</strong> Settings, and every corporation\'s programme and stock',
    'perm_settings_purpose' => '<strong>Purpose:</strong> System configuration and setup',
    'perm_seat_admin' => 'SeAT admin',
    'perm_seat_admin_desc' => 'Not a permission you can give: it\'s the Administrator tick on a SeAT account. It opens everything, and only it opens Diagnostics. Nobody else sees that page, or this part of Help.',
    'diagnostics_title' => 'Diagnostics',
    'diagnostics_intro' => 'For finding out why something doesn\'t work. It changes nothing; the only thing it sends is a test message, when you press the button for it.',
    'diagnostics_where' => 'It\'s in the menu above Settings, at <code>/blueprint-manager/diagnostic</code>. Only SeAT admins see it and can open it, the Admin permission is not enough. That goes for this page of Help too.',
    'diagnostics_open' => 'Open Diagnostics',
    'diagnostics_tabs' => 'What each tab is for',
    'diagnostics_tab_list' => [
        'Health Checks' => 'A quick look at everything. Start here.',
        'Master Test' => 'Runs all checks at once and counts what passed. After an install or an upgrade.',
        'System Validation' => 'Tables, game data and the link to Manager Core. When something should work but doesn\'t.',
        'Settings Health' => 'The settings in use, and which hangar divisions each library shows.',
        'Data Integrity' => 'Requests, containers and webhooks that look wrong.',
        'Notification Testing' => 'Every webhook and what it takes, with a test message.',
        'Programmes' => 'What a programme is missing, how fresh its contracts and jobs are, and what Plugin health would report.',
        'Request Trace' => 'One request from start to finish: who did what, and when.',
    ],

    'perm_settings_recommended' => '<strong>Recommended For:</strong> Directors, administrators',

    'permission_scenarios' => 'Permission Scenarios',
    'scenario_basic' => 'Basic Member',
    'scenario_basic_1' => 'View Blueprint Manager',
    'scenario_basic_2' => 'Request Blueprints',
    
    'scenario_manager' => 'Blueprint Manager',
    'scenario_manager_1' => 'View Blueprint Manager',
    'scenario_manager_2' => 'Request Blueprints',
    'scenario_manager_3' => 'Manage Blueprint Requests',
    
    'scenario_director' => 'Director',
    'scenario_director_1' => 'View Blueprint Manager',
    'scenario_director_2' => 'Request Blueprints',
    'scenario_director_3' => 'Manage Blueprint Requests',
    'scenario_director_4' => 'Admin',
    
    'configuration_note' => 'Configuration',
    'help_by_role' => 'Help follows these',
    'help_by_role_desc' => 'Everyone reads only what concerns them. Members don\'t see the parts about settings or handling requests, and request managers don\'t see the setup. If someone can\'t find something you see here, that\'s why.',
    'configuration_desc' => 'Assign permissions in SeAT\'s role management under Corporation → Access → Blueprint Manager.',

    // FAQ Section
    'faq_title' => 'Frequently Asked Questions',
    
    // FAQ Items
    'faq_1_q' => 'Do blueprints automatically update when I add new ones in-game?',
    'faq_1_a' => 'Yes! Blueprint Manager reads directly from SeAT\'s asset and blueprint tables, which sync automatically with EVE\'s ESI API. New blueprints, research changes, and location updates appear after SeAT\'s next sync (typically 15-60 minutes).',

    'faq_2_q' => 'Why don\'t I see any blueprints in the library?',
    'faq_2_a' => 'Check these common issues:<ul><li>Is at least one hangar division ticked in Settings, or a container configured?</li><li>Do the container names in your configurations match the names in game, capitals included?</li><li>Has SeAT synced your corporation\'s assets and blueprints recently?</li></ul>Originals only show from a container with a configuration.',

    'faq_2_a_member' => 'Whoever looks after Blueprint Manager picks what the library shows. If it\'s empty, ask them. If only a new copy is missing, wait for SeAT\'s next sync, typically 15-60 minutes.',

    'faq_3_q' => 'Can I organize blueprints from multiple corporations?',
    'faq_3_a' => 'Yes. Every corporation has its own configurations and hangar divisions, so you can manage the blueprints of several corporations in the same SeAT installation.',

    'faq_4_q' => 'Can I use wildcards in container names?',
    'faq_4_a' => 'No, <code>*</code> is read as a normal character. Use the match type instead:<ul><li><strong>Contains:</strong> "Frigate" matches "T1 Frigates", "Faction Frigates BPC"</li><li><strong>Starts With:</strong> "Capital" matches "Capital Ships", "Capital Modules"</li><li><strong>Exact Match:</strong> The whole name</li></ul>Capitals count: "frigate" does not match "Frigates".',

    'faq_5_q' => 'Can members request blueprints that aren\'t in the library?',
    'faq_5_a' => 'No, only what the library shows: its copies, and new copies of its originals if the corporation takes orders for them. What else can be ordered is set on the corporation\'s programme.',

    'faq_6_q' => 'Do notifications work with both Discord and Slack?',
    'faq_6_a' => 'Yes! Both Discord and Slack support webhook functionality. Simply create a webhook in your channel and paste the URL into Blueprint Manager\'s webhook configuration. The formatting works for both platforms.',

    'faq_7_q' => 'Can I have different notifications go to different channels?',
    'faq_7_a' => 'Yes! Create multiple webhook configurations with different URLs. Each webhook can be configured to notify for specific events, from a new request to stock running low, and optionally filtered by corporation.',

    'faq_8_q' => 'What\'s the difference between Approved and Delivered?',
    'faq_8_a' => '<ul><li><strong>Approved:</strong> A manager accepted the request and will get the copies ready</li><li><strong>Delivered:</strong> The contract was accepted, or a manager marked the request delivered</li></ul>In between, the request shows whether copies are being made, are ready, or are waiting for you in a contract.',

    'faq_9_q' => 'Can I cancel a request?',
    'faq_9_a' => 'Yes, until its contract is out. Open it under <strong>Requests</strong> and cancel it. The copies set aside for it are free again. Requests from before 3.0 can be deleted while they\'re pending or rejected.',

    'faq_10_q' => 'How far back does the statistics data go?',
    'faq_10_a' => 'To the first request. Nothing is deleted with time, so <strong>All Time</strong> covers everything. The other periods show the last 7, 30 or 90 days.',

    'faq_11_q' => 'Does this plugin handle BPOs or just BPCs?',
    'faq_11_a' => 'Both. Copies show from the hangar divisions picked in Settings and from configured containers. Originals only show from configured containers, so picking a division never puts your BPOs on display.',

    'faq_12_q' => 'Can I export the stock list?',
    'faq_12_a' => 'Yes. <strong>Stock</strong> exports to CSV, as filtered, and so does its list of missing originals. Requests and statistics have no export.',

    'faq_13_q' => 'Can another corporation see our blueprint library?',
    'faq_13_a' => 'Only if you let them. Every library is private to its own corporation by default. To share one, go to <strong>Settings → Library Sharing</strong>, pick the corporation, and choose who may see it: specific corporations, your whole alliance, or everyone who can access the plugin. Sharing covers viewing and requesting only. Your managers keep sole control of approving, rejecting and fulfilling requests, and of the statistics. If someone in another corporation sees an empty library or a "no blueprints configured" message, that library simply has not been shared with them yet.',

    // Troubleshooting Section
    'troubleshooting_guide' => 'Troubleshooting Guide',
    
    'trouble_no_blueprints' => 'No Blueprints Showing in Library',
    'symptom' => 'Symptom',
    'symptom_no_bp' => 'Library is empty or missing blueprints',
    'possible_causes' => 'Possible Causes & Solutions',
    
    'cause_1' => '1. Nothing Picked in Settings',
    'cause_1_fix' => '<ul><li>Go to Settings and select the corporation</li><li>Tick the hangar divisions the library should show and save them</li><li>Or add container configurations, with "Detect Containers" to find them</li></ul>',

    'cause_2' => '2. Containers Not Named In-Game',
    'cause_2_fix' => '<ul><li>In EVE Online, right-click containers and select "Set Name"</li><li>Give them descriptive names</li><li>Wait for next SeAT asset sync</li></ul>',

    'cause_3' => '3. Name Mismatch',
    'cause_3_fix' => '<ul><li>Check that the configured names match the container names, capitals included</li><li>Use the Contains or Starts With match type to cover several containers</li><li><code>*</code> is not a wildcard</li></ul>',

    'cause_4' => '4. SeAT Not Synced',
    'cause_4_fix' => '<ul><li>Check SeAT\'s job queue status</li><li>Verify corporation API tokens are valid</li><li>Ensure assets and blueprints scopes are enabled</li></ul>',

    'trouble_webhooks' => 'Webhooks Not Working',
    'symptom_webhook' => 'No notifications appearing in Discord/Slack',
    'webhook_solutions' => 'Solutions:',
    'webhook_sol_1' => '<strong>Test the Webhook:</strong> Use the Test button in webhook configuration',
    'webhook_sol_2' => '<strong>Check URL:</strong> Ensure webhook URL is correct and not expired',
    'webhook_sol_3' => '<strong>Verify Events:</strong> Make sure the event type is enabled (created, approved, etc.)',
    'webhook_sol_4' => '<strong>Corporation Filter:</strong> If set, webhook only fires for that corporation',
    'webhook_sol_5' => '<strong>Check Logs:</strong> Look at SeAT logs for error messages',

    'trouble_not_updating' => 'Blueprints Not Updating',
    'symptom_update' => 'New blueprints or research changes not appearing',
    'update_solutions' => 'Solutions:',
    'update_sol_1' => 'Blueprint Manager doesn\'t sync data itself - it reads from SeAT',
    'update_sol_2' => 'Check when SeAT last synced this corporation\'s assets',
    'update_sol_3' => 'Typical sync interval is 15-60 minutes',
    'update_sol_4' => 'Force a manual sync from SeAT if needed',
    'update_sol_5' => 'Refresh the page after SeAT syncs',
    
    'understanding_flow' => 'Understanding Data Flow',
    'data_flow' => 'EVE ESI → SeAT Sync → SeAT Database → Blueprint Manager reads from database',

    'trouble_permissions' => 'Permission Errors',
    'symptom_perm' => '"Access denied" or "Insufficient permissions"',
    'perm_solutions' => 'Solutions:',
    'perm_sol_1' => 'Check SeAT role configuration',
    'perm_sol_2' => 'Verify the user has the correct Blueprint Manager permissions',
    'perm_sol_3' => 'Ensure corporation access is granted',
    'perm_sol_4' => 'Log out and back in to refresh permissions',

    'trouble_statistics' => 'Statistics Not Showing Data',
    'symptom_stats' => 'Statistics page empty or showing zeros',
    'stats_reasons' => 'Common Reasons:',
    'stats_reason_1' => 'No requests have been created yet',
    'stats_reason_2' => 'Time period selected has no activity',
    'stats_reason_3' => 'Corporation filter excluding all requests',
    'stats_reason_4' => 'Try selecting "All Time" or a longer period',

    'trouble_detection' => 'Container Detection Not Finding Containers',
    'symptom_detect' => 'Detection shows no results',
    'detect_checklist' => 'Checklist:',
    'detect_check_1' => 'Containers must be named in-game',
    'detect_check_2' => 'Containers must actually contain blueprints',
    'detect_check_3' => 'SeAT must have synced assets recently',
    'detect_check_4' => 'Untick every hangar division to scan them all',
    'detect_check_5' => 'Check the selected corporation has blueprints',

    'getting_help' => 'Getting Help',
    'help_steps' => 'If you\'re still experiencing issues:',
    'help_1' => 'Check the <a href="https://github.com/MattFalahe/blueprint-manager/issues" target="_blank">GitHub Issues</a> page',
    'help_2' => 'Review SeAT logs for error messages',
    'help_3' => 'Verify your SeAT installation is up to date',
    'help_4' => 'Create a new issue with:',
    'help_4_1' => 'SeAT version',
    'help_4_2' => 'Blueprint Manager version',
    'help_4_3' => 'Description of the problem',
    'help_4_4' => 'Steps to reproduce',
    'help_4_5' => 'Any error messages',

    'orders' => [
        'member_title' => 'Asking for copies',
        'member' => [
            'Open the <strong>Library</strong>, find a blueprint and click it.',
            'Pick how many copies you want from a line and press <strong>Add</strong>. Copies the library has are held for you.',
            'No free copy? Blueprints marked <strong>can be made</strong> have an original, so you can <strong>order copies</strong> with the runs you need. The price and the longest it can take show before you order.',
            'Pick where to collect them or have them delivered, add a note if it helps, and send. Everything in the basket goes out as one request.',
            'Follow it under <strong>Requests</strong>. You can cancel it until its contract is out.',
        ],
        'basket_title' => 'Your basket',
        'basket' => [
            'Copies in your basket are held for 30 minutes, or as long as the programme says. Others see them as "in a basket" and can\'t take them.',
            'When the time runs out, the copies are free again but the basket stays. Sending it holds them again, if they are still there.',
            'Once sent, copies stay set aside until the request is delivered, rejected or cancelled.',
            'The price is an estimate until you send, and fixed from then on. If the corporation doesn\'t charge, it says free. <strong>Price on request</strong> means the manager agrees it with you.',
        ],
        'build_title' => 'Everything needed to build something',
        'build' => [
            'Open a blueprint and press <strong>Add everything needed to build it</strong>. For a Rorqual that\'s its own blueprint and the 19 component blueprints under it.',
            'Say how many you want to build and the ME you expect. A lower ME needs more materials, so more runs of the components.',
            'Free copies with enough runs and at least that ME are picked first. What\'s left is asked for as new copies, if the corporation has the original and takes orders for it. Those take longer, and the list says how long.',
            'Untick what you already have. Anything only that part needed goes with it.',
            'Nothing is asked for yet: the list goes in your basket, and you can still change it there.',
            'Bonuses of the structure and its rigs aren\'t counted, so with them you need a little less. Things made in reactions are named under the list, since their formulas can\'t be copied.',
        ],
        'stages_title' => 'What the stages mean',
        'stages' => [
            '<strong>Waiting for approval:</strong> sent, and nobody has looked at it yet.',
            '<strong>Approved:</strong> a manager accepted it.',
            '<strong>Copying:</strong> a copy job for it is running.',
            '<strong>Ready to contract:</strong> every copy is there.',
            '<strong>Contract sent:</strong> a contract with the request\'s key is waiting for you in game.',
            '<strong>Delivered:</strong> you accepted the contract, or a manager marked it delivered.',
        ],
        'manager_title' => 'Handling requests',
        'manager' => [
            'Open a request under <strong>Requests</strong> and approve or reject it. A single blueprint can be rejected and the rest still go out.',
            'Start the copy jobs it needs. A job with the same blueprint, copies and runs is linked by itself. If yours differ, link the job by hand.',
            'When everything is there, the request turns to <strong>Ready to contract</strong>. Its details show who the contract goes to, for how much, and the key to put in the description, each with a copy button.',
            'Blueprint Manager finds the contract by its key, checks it, and marks the request delivered once it\'s accepted. Without a contract, press <strong>Mark delivered</strong>.',
        ],
        'flags_title' => 'What gets checked in a contract',
        'flags' => [
            'It goes to one of the requester\'s characters.',
            'It holds the blueprints and amounts that were asked for. EVE doesn\'t say which ME, TE or runs a contracted copy has, so a wrong one shows up only as a set-aside copy that is still in the hangar.',
            'It doesn\'t ask for more than the quote.',
            'The key is used once.',
            'A contract that is rejected, cancelled or runs out sends the request back to <strong>Ready to contract</strong>, with a note.',
        ],
        'old_title' => 'Requests from before 3.0',
        'old' => 'They stay in the list and work as they did: approve, reject and mark delivered by hand.',
        'notify_title' => 'Discord and Slack',
        'notify' => [
            '<strong>Created, approved, rejected, fulfilled:</strong> one message per request, listing its blueprints.',
            '<strong>Copies ready to contract</strong> and <strong>Contract needs a look:</strong> for whoever makes the contracts.',
            '<strong>Stock running low</strong> and <strong>Daily list of low stock:</strong> for whoever makes the copies.',
            '<strong>Plugin health:</strong> for whoever looks after SeAT. It says what looks set up but won\'t work: a deleted webhook, a container name that matches nothing, a contract character without a token, or notifications that can never go off. It comes when the list changes, weekly while something is open, and once when all is fixed.',
            'The last five are new in 3.0 and off until you tick them on a webhook in Settings.',
        ],
        'requester_title' => 'Telling whoever made the request',
        'requester' => [
            '<strong>A mention in the channel:</strong> on a webhook, tick <strong>Also mention whoever made the request</strong> under approved, rejected, fulfilled, copies ready or contract needs a look.',
            '<strong>A private message:</strong> under <strong>Programmes & Prices → Private messages</strong>, tick the steps SeAT Connector\'s Discord bot should tell them about. Each step is sent once.',
            'Both are off until you tick them, and both need <strong>SeAT Connector</strong>. Members have to link their Discord account there. Anyone who hasn\'t is skipped, and the channel message goes out without a mention.',
            'Someone who takes no private messages from your Discord server doesn\'t get them. Nothing else is held up by that.',
        ],
    ],

    'programmes_help' => [
        'title' => 'Programmes & Prices',
        'intro' => 'A programme is how a corporation hands out its copies. You don\'t need one to take requests, but prices, delivery, minimums and contract checks need it. Without one, copies are free.',
        'setup' => [
            'Open <strong>Programmes & Prices</strong> and start one for your corporation. This needs the Admin permission.',
            'Pick who the contracts come from: the corporation, or one character whose token SeAT has.',
            'Decide whether copies cost something. With <strong>Charge for copies</strong> on, the library shows an estimated price for every blueprint. Off, it says they\'re free, and your price classes are kept for later. <span class="badge badge-success">NEW</span>',
            'Add price classes and pick the branches of the blueprint tree each one covers. Tick one class as the default for everything else.',
            'Add your places: where copies are picked up for free, and where you deliver for a fee. Search a station, structure or system, and a contract made somewhere else is flagged on the request. <span class="badge badge-success">NEW</span>',
            'Under <strong>Private messages</strong>, tick what requesters should be told on Discord. It needs SeAT Connector and its bot. <span class="badge badge-success">NEW</span>',
            'Decide what can be ordered. By default that\'s only blueprints the library shows an original of, so members don\'t learn what else you own.',
            'The list at the top shows every programme you can manage, whether it takes requests, and who runs it. <strong>Stop</strong> ends new requests: open ones carry on, everything is kept, and <strong>Start again</strong> brings it back. Only a programme nobody ever requested from can be removed. <span class="badge badge-success">NEW</span>',
        ],
        'shop_title' => 'Public shop',
        'shop_intro' => 'A page anyone with the address can open and order copies from, without a SeAT account. It\'s closed until you open it.',
        'shop' => [
            'Give it an address, pick the shelves or branches that are for sale, and switch on <strong>Open the shop</strong>. Visitors see only the free copies you picked, with your prices. Originals, shelf names and everything else stay private.',
            'A visitor types the exact name of the character or corporation the contract should go to. It\'s looked up while they type, in SeAT first, then with EVE, then on zKillboard if EVE doesn\'t answer, and they can\'t order until it\'s found. Someone signed in to SeAT orders as their main character.',
            'Anyone can type any name, so a found name isn\'t proof of who ordered. Discord and the request say there\'s no SeAT account behind it, and link to who it is.',
            'A guest\'s order sets nothing aside until a manager approves it, so a stranger can\'t lock up your stock. The request says how many copies are still free. If too few are left, reject that line or wait.',
            'Approved orders work like any other request: make the contract with the order\'s key in its description. The guest follows it on a page of their own.',
            'One character or corporation can have three open orders, and fifty guest orders can wait at once.',
            'Stopping a programme closes its shop too.',
        ],
        'price_title' => 'How a price is worked out',
        'price' => [
            'One copy costs (ISK per copy + runs × ISK per run) × the ME percentage × the TE percentage, rounded to the step you set. That times the number of copies is the price.',
            'A price set for a single blueprint goes first, then the class on the closest branch, then the default class.',
            'ME 10 and TE 20 are 100%. Lower levels follow a straight line down to 50%, and you can change the end of the line or any level on it.',
            'A sent request keeps its price when you change yours.',
            'Prices only count while <strong>Charge for copies</strong> is on. The most runs of a class count either way.',
            'A blueprint no class covers has its price on request, so tick a default class.',
        ],
        'people_title' => 'Who can do what',
        'people' => [
            '<strong>Managers</strong> named on a programme handle its requests, prices and minimums. They only need the View permission.',
            '<strong>Viewers</strong> see its requests and stock and change nothing.',
            'Name an account or a whole SeAT role. Only people with the Admin permission can name others.',
            'The global <strong>Manage Blueprint Requests</strong> permission still works, for the corporations its holder is in.',
        ],
    ],

    'stock_help' => [
        'title' => 'Stock',
        'stock' => [
            'Every blueprint with its originals, free copies, copies set aside, and copies being made.',
            'Give a price class a <strong>minimum</strong> and blueprints with an original show as Low or Out when fewer copies are free. A single blueprint can have its own minimum, and 0 stops watching it.',
            'A webhook can say when a blueprint drops below its minimum, and list everything that is low once a day.',
            'Export the list to CSV, as filtered.',
        ],
        'missing_title' => 'Missing originals',
        'missing' => [
            'Tech I blueprints you don\'t own an original of. Pick the branches that matter to you on the programme.',
            'If another corporation whose library you can see has one, it\'s named, so you know who to ask.',
        ],
    ],
];
