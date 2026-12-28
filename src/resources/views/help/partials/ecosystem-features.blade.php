{{-- Features that need another plugin get boxes of their own, so a missing
     plugin shows on the feature it takes away. Red: a crucial plugin is
     missing. Yellow: only an optional one is missing. --}}
@php
    $hub = $ecosystem['hub'];
    $hr = $ecosystem['features']['hr-engagement'];
    $roleNames = $ecosystem['features']['role-names'];
    $pings = $ecosystem['features']['requester-pings'];
@endphp
<h4 class="eco-heading"><i class="fas fa-project-diagram"></i> With other plugins</h4>
<p>These need another plugin. <a href="#plugins" data-goto="plugins">Plugins &amp; Ecosystem</a> says what each one adds and whether this server has it.</p>
<div class="feature-grid">
    <div class="feature-item eco-box eco-hub eco-{{ $hub['state'] }}{{ $hub['state'] !== 'on' ? ' eco-pulse' : '' }}">
        @if($hub['banner'])
            <span class="eco-banner">{{ $hub['banner'] }}</span>
        @endif
        <i class="fas fa-network-wired"></i>
        <h5>Manager Core: The Ecosystem Era</h5>
        <p>Manager Core links the plugins: what happens in one reaches the others, and one can ask another for what it knows.</p>
        <p>Through it, other plugins hear when a blueprint is requested, approved, rejected or delivered, and can ask Blueprint Manager for a member's or a corporation's request figures. From 1.2.1 its Watchdog also warns if Blueprint Manager stops loading.</p>
        @if(!$hub['installed'])
            <p class="eco-note">Manager Core is not installed on this server. Blueprint Manager's own pages work the same without it.</p>
        @endif
    </div>
    <div class="feature-item eco-box eco-{{ $hr['state'] }}{{ $hr['state'] !== 'on' ? ' eco-pulse' : '' }}">
        @if($hr['banner'])
            <span class="eco-banner">{{ $hr['banner'] }}</span>
        @endif
        <i class="fas fa-users"></i>
        <h5>Blueprint requests in HR Manager</h5>
        <p>HR Manager's member pages show how many blueprints a member asked for, how many were delivered or rejected, and which ones they ask for most.</p>
        @if($hr['state'] === 'on')
            <span class="badge badge-success eco-tag">With Manager Core and HR Manager</span>
        @else
            <p class="eco-note">Needs {{ $hr['needs'] }}. Blueprint Manager itself works the same without it.</p>
        @endif
    </div>
    <div class="feature-item eco-box eco-{{ $roleNames['state'] }}{{ $roleNames['state'] !== 'on' ? ' eco-pulse' : '' }}">
        @if($roleNames['banner'])
            <span class="eco-banner">{{ $roleNames['banner'] }}</span>
        @endif
        <i class="fas fa-user-tag"></i>
        <h5>Roles picked by name</h5>
        <p>A webhook lists your Discord roles to pick from for each notification, instead of a role ID typed by hand.</p>
        @if($roleNames['state'] === 'on')
            <span class="badge badge-success eco-tag">With {{ $roleNames['using'] }}</span>
        @else
            <p class="eco-note">Needs {{ $roleNames['needs'] }}. Until then, type a role as its ID.</p>
        @endif
    </div>
    <div class="feature-item eco-box eco-{{ $pings['state'] }}{{ $pings['state'] !== 'on' ? ' eco-pulse' : '' }}">
        @if($pings['banner'])
            <span class="eco-banner">{{ $pings['banner'] }}</span>
        @endif
        <i class="fas fa-paper-plane"></i>
        <h5>Requesters told on Discord <span class="badge badge-success">NEW</span></h5>
        <p>A webhook can mention whoever made the request, and a Discord bot can tell them in private when it's approved, rejected, ready, in a contract or delivered.</p>
        @if($pings['state'] === 'on')
            <span class="badge badge-success eco-tag">With {{ $pings['using'] }}</span>
        @else
            <p class="eco-note">Needs {{ $pings['needs'] }}. Until then, a webhook can mention roles.</p>
        @endif
    </div>
</div>
