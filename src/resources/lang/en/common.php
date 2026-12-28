<?php

return [
    // General
    'blueprint_manager' => 'Blueprint Manager',
    'blueprint_library' => 'Blueprint Library',
    'blueprints' => 'Blueprints',
    'blueprint' => 'Blueprint',
    
    // Blueprint types
    'type' => 'Type',
    'bpo' => 'BPO',
    'bpc' => 'BPC',
    'original' => 'Original',
    'copy' => 'Copy',
    
    // Categories
    'category' => 'Category',
    'all_categories' => 'All Categories',
    'no_category' => 'No Category',
    
    // Blueprint properties
    'material_efficiency' => 'Material Efficiency',
    'time_efficiency' => 'Time Efficiency',
    'me' => 'ME',
    'te' => 'TE',
    'runs' => 'Runs',
    'quantity' => 'Quantity',
    'location' => 'Location',
    'container' => 'Container',
    
    // Statistics
    'min' => 'Min',
    'max' => 'Max',
    'avg' => 'Average',
    'total' => 'Total',
    
    // Requests
    'request' => 'Request',
    'requests' => 'Requests',
    'request_blueprint' => 'Request Blueprint',
    'my_requests' => 'My Requests',
    'pending_requests' => 'Pending Requests',
    'approved_requests' => 'Approved Requests',
    'fulfilled_requests' => 'Fulfilled Requests',
    'rejected_requests' => 'Rejected Requests',
    
    // Request status
    'status' => 'Status',
    'all_status' => 'All Status',
    'pending' => 'Pending',
    'approved' => 'Approved',
    'fulfilled' => 'Fulfilled',
    'rejected' => 'Rejected',
    
    // Request actions
    'approve' => 'Approve',
    'reject' => 'Reject',
    'fulfill' => 'Fulfill',
    'submit' => 'Submit',
    'cancel' => 'Cancel',
    
    // Settings
    'settings' => 'Settings',
    'container_configuration' => 'Container Configuration',
    'add_configuration' => 'Add Configuration',
    'edit_configuration' => 'Edit Configuration',
    'delete_configuration' => 'Delete Configuration',
    'detect_containers' => 'Detect Containers',
    
    // Container config
    'container_name' => 'Container Name',
    'display_category' => 'Display Category',
    'match_type' => 'Match Type',
    'exact' => 'Exact Match',
    'contains' => 'Contains',
    'starts_with' => 'Starts With',
    'enabled' => 'Enabled',
    'disabled' => 'Disabled',
    'priority' => 'Priority',
    
    // Common actions
    'actions' => 'Actions',
    'save' => 'Save',
    'delete' => 'Delete',
    'edit' => 'Edit',
    'view' => 'View',
    'close' => 'Close',
    'refresh' => 'Refresh',
    'filter' => 'Filter',
    'search' => 'Search',
    'export' => 'Export',
    
    // Messages
    'no_blueprints' => 'No blueprints found',
    'no_requests' => 'No requests found',
    'no_configurations' => 'No container configurations found',
    'loading' => 'Loading...',
    'success' => 'Success',
    'error' => 'Error',
    
    // Corporation
    'corporation' => 'Corporation',
    'all_corporations' => 'All Corporations',
    'select_corporation' => 'Select Corporation',
    
    // Research
    'research' => 'Research',
    'in_research' => 'In Research',
    'copying' => 'Copying',
    'me_research' => 'ME Research',
    'te_research' => 'TE Research',
    
    // Notes
    'notes' => 'Notes',
    'response_notes' => 'Response Notes',
    'add_notes' => 'Add Notes',
    
    // Time
    'requested_at' => 'Requested At',
    'approved_at' => 'Approved At',
    'fulfilled_at' => 'Fulfilled At',
    'rejected_at' => 'Rejected At',
    
    // Characters
    'requesting_character' => 'Requesting Character',
    'requested_by' => 'Requested By',
    'approved_by' => 'Approved By',
    'fulfilled_by' => 'Fulfilled By',

    // Webhooks
    'webhooks' => 'Discord Webhooks',
    'webhook_name' => 'Webhook Name',
    'webhook_url' => 'Webhook URL',
    'webhook_configuration' => 'Webhook Configuration',
    'add_webhook' => 'Add Webhook',
    'edit_webhook' => 'Edit Webhook',
    'delete_webhook' => 'Delete Webhook',
    'test_webhook' => 'Test Webhook',
    'settings_menu' => 'Settings Menu',
    'settings_group_library' => 'Library',
    'settings_group_alerts' => 'Alerts',
    'settings_scope' => 'How settings apply',
    'settings_scope_text' => 'Containers, hangar divisions and sharing are set for each corporation. A webhook takes one corporation or all of them. Prices, managers and delivery places are on their own page:',
    'notify_on_created' => 'Notify on Created',
    'notify_on_approved' => 'Notify on Approved',
    'notify_on_rejected' => 'Notify on Rejected',
    'notify_on_fulfilled' => 'Notify on Fulfilled',
    'notify_more' => 'Also',
    'notify_on_ready' => 'Copies ready to contract',
    'notify_on_contract_flagged' => 'Contract needs a look',
    'notify_on_stock_low' => 'Stock running low',
    'notify_on_stock_summary' => 'Daily list of low stock',
    'notify_on_plugin_health' => 'Plugin health',
    'mention_requester' => 'Also mention whoever made the request',
    'mention_requester_help' => 'Members can be mentioned once they have linked their Discord account in SeAT Connector. For anyone else the message goes out without a mention.',
    'notify_help_plugin_health' => 'Discord role to mention when something in Blueprint Manager looks set up but won\'t work, like a deleted webhook',
    'notify_help_ready' => 'Discord role to mention when ordered copies are finished and can be contracted',
    'notify_help_contract_flagged' => 'Discord role to mention when a contract doesn\'t match its request, or came to nothing',
    'notify_help_stock_low' => 'Discord role to mention when a blueprint drops below its minimum',
    'notify_help_stock_summary' => 'Discord role to mention with the daily list of what is below its minimum',
    'all_corporations_webhook' => 'All Corporations',
    'webhook_description' => 'Configure Discord webhooks to receive notifications about blueprint requests, their contracts and low stock.',
    'no_webhooks' => 'No webhook configurations found',

    // Library page
    'library_of' => 'Library of',
    'library_search' => 'Search every blueprint by name',
    'library_shelves' => 'Our shelves',
    'library_tree' => 'Blueprint tree',
    'library_open_settings' => 'Open Settings',
    'library_divisions_hint' => 'Only containers with a configuration show here. Pick hangar divisions in Settings to show every copy in them.',
    'library_none_visible' => 'There is no library you can see yet. Either SeAT has no blueprints for your corporation, or nobody has shared a library with it.',
    'library_failed' => 'The library could not be loaded. The SeAT log has the reason.',
    'shelf' => 'Shelf',
    'est_price' => 'Est. price',
    'est_price_help' => 'What one copy costs, from the cheapest to the most expensive one here. The basket has the exact price.',
    'stock' => 'Stock',
    'unsorted' => 'Unsorted',
    'library_js' => [
        'all' => 'All',
        'unsorted' => 'Unsorted',
        'other' => 'Other',
        'types' => ':count types',
        'types_one' => ':count type',
        'available' => ':count available',
        'none_free' => 'none free',
        'in_job' => ':count in a job',
        'originals' => ':count originals',
        'originals_one' => ':count original',
        'runs' => ':count runs',
        'runs_one' => ':count run',
        'original' => 'original',
        'copying' => 'copying, :time',
        'researching' => 'researching',
        'ready' => 'ready to deliver',
        'left' => ':time left',
        'job_copying' => 'Copying: :copies x :runs',
        'job_me' => 'ME research: :from to :to',
        'job_te' => 'TE research: :from to :to',
        'empty' => 'Nothing on the shelves yet.',
        'empty_search' => 'No blueprint here has that name.',
        'failed' => 'The library could not be loaded.',
        'mine' => ':count in your basket',
        'baskets' => ':count in a basket',
        'pending' => ':count in a pending request',
    ],

    // Library Sharing (visibility)
    'library_sharing' => 'Library Sharing',
    'about_library_sharing' => 'About Library Sharing:',
    'library_sharing_description' => 'Control who, beyond the owning corporation, can view and request from a library. Request management and statistics always stay with the owning corporation, regardless of this setting.',
    'who_can_see' => 'Who can see this library?',
    'visibility_corp' => 'Only this corporation (private)',
    'visibility_corporations' => 'Specific corporations',
    'visibility_alliance' => "Everyone in this corporation's alliance",
    'visibility_all' => 'Everyone who can access the plugin',
    'visibility_corp_help' => 'Default. Only members of this corporation can see its library.',
    'visibility_corporations_help' => 'Pick the corporations allowed to view and request from this library.',
    'visibility_alliance_help' => "Any member of a corporation in this corporation's alliance can view and request.",
    'visibility_all_help' => 'Anyone with Blueprint Manager access can view and request from this library.',
    'shared_corporations' => 'Shared with corporations',
    'shared_corporations_help' => 'Members of these corporations can view this library and submit requests. They cannot manage requests or see statistics.',
];
