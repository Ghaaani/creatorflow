{{-- One rendered design per layout family. Client code clones a template and
     fills it with a saved design snapshot (hydrateDesign), so a saved creation
     always re-renders with its own layout, text, photo, price and style. --}}
@foreach(\App\Support\Demo\DemoCreations::templatePosts() as $layout => $post)
    <template data-design-template="{{ $layout }}"><div class="cf-post-frame"><x-design :post="$post" /></div></template>
@endforeach
