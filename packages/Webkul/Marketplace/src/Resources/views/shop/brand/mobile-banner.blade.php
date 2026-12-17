{{--
    Home page only, on Bagisto's vue-app-mount.before hook: runs after the
    carousel markup is parsed and before Vue compiles it. Bagisto's carousel
    has one image per slide, so BagHub slides carry an extra `mobile_image`
    (see Brand::HOME_BANNERS); on phones this swaps it into the carousel's
    `:images` data and the server-rendered first slide. It also tags the
    carousel with .bh-hero (class fallthrough to Vue's root) for baghub.css.
    No core Shop file is edited.
--}}
<script data-baghub-banners>
    (function () {
        var dir = @json(\Webkul\Marketplace\Support\Brand::ASSET_DIR . '/');
        var phone = window.matchMedia('(max-width: 767px)').matches;

        Array.prototype.forEach.call(document.getElementsByTagName('v-carousel'), function (carousel) {
            var images;

            try {
                images = JSON.parse(carousel.getAttribute(':images') || '[]');
            } catch (e) {
                return;
            }

            if (! images.some(function (slide) { return String(slide.image || '').indexOf(dir) !== -1; })) {
                return;
            }

            carousel.classList.add('bh-hero');

            if (! phone) {
                return;
            }

            images.forEach(function (slide, index) {
                if (! slide.mobile_image) {
                    return;
                }

                if (index === 0) {
                    var first = carousel.querySelector('img');

                    if (first) {
                        first.removeAttribute('srcset');
                        first.src = slide.mobile_image;
                    }
                }

                slide.image = slide.mobile_image;
            });

            carousel.setAttribute(':images', JSON.stringify(images));
        });
    })();
</script>
