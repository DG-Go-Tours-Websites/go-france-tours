<ul class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach($items as $item)
        <li class="relative isolate flex min-h-52 items-end overflow-hidden rounded bg-brand-blue">
            @if($item->image)<x-picture :path="$item->image" alt="" sizes="(min-width: 1024px) 25vw, 50vw" class="absolute inset-0 -z-10 h-full w-full object-cover"/>@endif
            <a href="{{ route($itemRoute, $item->slug) }}" class="block w-full bg-gradient-to-t from-ink/90 to-transparent p-4 pt-14 font-bold text-white after:absolute after:inset-0">{{ $item->name }}</a>
        </li>
    @endforeach
</ul>
