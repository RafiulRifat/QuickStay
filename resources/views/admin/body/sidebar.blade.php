<aside class="sidebar-wrapper">
    <div class="p-4"><h4>QuickStay Grand</h4>
    @foreach(['/operations'=>'Operations','/booking/list'=>'Reservations','/room/type/list'=>'Room inventory','/all/team'=>'Team','/book/area'=>'Homepage','/'=>'Guest website'] as $url=>$label)
        <p><a href="{{ $url }}">{{ $label }}</a></p>
    @endforeach
    </div>
</aside>
