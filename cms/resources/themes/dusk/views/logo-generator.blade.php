<x-app-layout>
    @push('title', __('Generator'))

    <div class="col-span-12">
        <x-content.content-card icon="hotel-icon" classes="border border-gray-900">
            <x-slot:title>
                {{ __('Logo generator') }}
            </x-slot:title>

            <x-slot:under-title>
                {{ __('Generate your very own logo') }}
            </x-slot:under-title>

            <div class="px-2 text-sm text-gray-200">
                <div x-data="logoGenerator()" class="mt-4">
                    <div class="grid grid-cols-6 gap-3">
                        <div x-bind:class="{'bg-gray-200 bg-gray-900 ring-2 ring-emerald-700': fontType === 'atom'}" class="h-24 rounded border border-gray-700 p-2 flex gap-2 justify-center items-center transition duration-300 ease-in-out hover:bg-gray-200 hover:bg-gray-900 cursor-pointer" x-on:click="selectFont('atom')">
                            <img src="{{ asset('/assets/images/logo-generator/atom/a.png') }}" alt="Letter a">
                            <img src="{{ asset('/assets/images/logo-generator/atom/b.png') }}" alt="Letter b">
                            <img src="{{ asset('/assets/images/logo-generator/atom/c.png') }}" alt="Letter c">
                        </div>

                        <div x-bind:class="{'bg-gray-200 bg-gray-900 ring-2 ring-emerald-700': fontType === 'sunrise'}" class="h-24 rounded border border-gray-700 p-2 flex gap-2 justify-center items-center transition duration-300 ease-in-out hover:bg-gray-200 hover:bg-gray-900 cursor-pointer" x-on:click="selectFont('sunrise')">
                            <img src="{{ asset('/assets/images/logo-generator/sunrise/a.png') }}" alt="Letter a">
                            <img src="{{ asset('/assets/images/logo-generator/sunrise/b.png') }}" alt="Letter b">
                            <img src="{{ asset('/assets/images/logo-generator/sunrise/c.png') }}" alt="Letter c">
                        </div>

                        <div x-bind:class="{'bg-gray-200 bg-gray-900 ring-2 ring-emerald-700': fontType === 'marine'}" class="h-24 rounded border border-gray-700 p-2 flex gap-2 justify-center items-center transition duration-300 ease-in-out hover:bg-gray-200 hover:bg-gray-900 cursor-pointer" x-on:click="selectFont('marine')">
                            <img src="{{ asset('/assets/images/logo-generator/marine/a.png') }}" alt="Letter a">
                            <img src="{{ asset('/assets/images/logo-generator/marine/b.png') }}" alt="Letter b">
                            <img src="{{ asset('/assets/images/logo-generator/marine/c.png') }}" alt="Letter c">
                        </div>

                        <div x-bind:class="{'bg-gray-200 bg-gray-900 ring-2 ring-emerald-700': fontType === 'danlie'}" class="h-24 rounded border border-gray-700 p-2 flex gap-2 justify-center items-center transition duration-300 ease-in-out hover:bg-gray-200 hover:bg-gray-900 cursor-pointer" x-on:click="selectFont('danlie')">
                            <img src="{{ asset('/assets/images/logo-generator/danlie/a.png') }}" alt="Letter a">
                            <img src="{{ asset('/assets/images/logo-generator/danlie/b.png') }}" alt="Letter b">
                            <img src="{{ asset('/assets/images/logo-generator/danlie/c.png') }}" alt="Letter c">
                        </div>

                        <div x-bind:class="{'bg-gray-200 bg-gray-900 ring-2 ring-emerald-700': fontType === 'habton'}" class="h-24 rounded border border-gray-700 p-2 flex gap-2 justify-center items-center transition duration-300 ease-in-out hover:bg-gray-200 hover:bg-gray-900 cursor-pointer" x-on:click="selectFont('habton')">
                            <img src="{{ asset('/assets/images/logo-generator/habton/a.png') }}" alt="Letter a">
                            <img src="{{ asset('/assets/images/logo-generator/habton/b.png') }}" alt="Letter b">
                            <img src="{{ asset('/assets/images/logo-generator/habton/c.png') }}" alt="Letter c">
                        </div>

                        <div x-bind:class="{'bg-gray-200 bg-gray-900 ring-2 ring-emerald-700': fontType === 'habton_capitalized'}" class="h-24 rounded border border-gray-700 p-2 flex gap-2 justify-center items-center transition duration-300 ease-in-out hover:bg-gray-200 hover:bg-gray-900 cursor-pointer" x-on:click="selectFont('habton_capitalized')">
                            <img src="{{ asset('/assets/images/logo-generator/habton_capitalized/a.png') }}" alt="Letter a">
                            <img src="{{ asset('/assets/images/logo-generator/habton_capitalized/b.png') }}" alt="Letter b">
                            <img src="{{ asset('/assets/images/logo-generator/habton_capitalized/c.png') }}" alt="Letter c">
                        </div>

                        <div x-bind:class="{'bg-gray-200 bg-gray-900 ring-2 ring-emerald-700': fontType === 'habbo_modern'}" class="h-24 rounded border border-gray-700 p-2 flex gap-2 justify-center items-center transition duration-300 ease-in-out hover:bg-gray-200 hover:bg-gray-900 cursor-pointer" x-on:click="selectFont('habbo_modern')">
                            <img src="{{ asset('/assets/images/logo-generator/habbo_modern/a.png') }}" alt="Letter a">
                            <img src="{{ asset('/assets/images/logo-generator/habbo_modern/b.png') }}" alt="Letter b">
                            <img src="{{ asset('/assets/images/logo-generator/habbo_modern/c.png') }}" alt="Letter c">
                        </div>

                    </div>

                   <div class="mt-4">
                       <label for="text" class="font-bold"> {{ __('Logo text') }} </label>
                       <input x-model="text" class="mt-2 focus:ring-0 border-4  rounded bg-gray-800 border-gray-700 text-gray-200 focus:border-[#eeb425] w-full" id="text" type="text" name="text" placeholder="Type here...">
                       <div id="logoContainer" class="flex mt-4" :class="text !== '' ? 'mb-4' : ''" style="gap: 2px;" x-html="generateLogoHtml"></div>
                       <div class="flex gap-4 justify-between">
                           <button @click="downloadLogo()" class="w-full rounded bg-[#eeb425] text-white p-2 border-2 border-yellow-400 transition ease-in-out duration-200 hover:bg-[#d49f1c] font-semibold"> {{ __('Download logo') }} </button>
                           <button @click="useLogo()" class="w-full rounded bg-green-600 hover:bg-green-700 text-white p-2 border-2 border-green-500 transition ease-in-out duration-150 font-semibold"> {{ __('Use logo') }} </button>
                       </div>
                   </div>
                </div>
            </div>
        </x-content.content-card>
    </div>

    {{-- SweetAlert2 loaded lazily — if CDN is unavailable the Alpine component still works --}}
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <script>
        // Safe wrapper: no-ops silently if SweetAlert2 didn't load (offline / CDN blocked).
        function lgToast(icon, title) {
            if (typeof Swal === 'undefined') { console.warn('[logo-gen]', icon, title); return; }
            Swal.fire({
                toast: true, icon: icon, title: title,
                position: 'top-end', showConfirmButton: false,
                timer: 3000, timerProgressBar: true
            });
        }

        function logoGenerator() {
            return {
                fontType: 'atom',
                text: '',

                get generateLogoHtml() {
                    var sanitized = this.text.toLowerCase().replace(/[^a-z ]/g, '');
                    var html = '';
                    for (var i = 0; i < sanitized.length; i++) {
                        var ch = sanitized[i];
                        html += ch === ' '
                            ? '<div style="width:15px;"></div>'
                            : '<img src="/assets/images/logo-generator/' + this.fontType + '/' + ch + '.png" alt="' + ch + '">';
                    }
                    return html;
                },

                buildCanvas: async function () {
                    var sanitized = this.text.toLowerCase().replace(/[^a-z ]/g, '');
                    if (!sanitized.trim()) {
                        lgToast('warning', 'Please enter some text first.');
                        return null;
                    }

                    var GAP = 2, SPACE_W = 15;
                    var font = this.fontType;

                    var images = await Promise.all(
                        sanitized.split('').map(function (ch) {
                            if (ch === ' ') return Promise.resolve(null);
                            return new Promise(function (resolve, reject) {
                                var img = new Image();
                                img.onload  = function () { resolve(img); };
                                img.onerror = function () { reject(new Error('Missing glyph: "' + ch + '"')); };
                                img.src = '/assets/images/logo-generator/' + font + '/' + ch + '.png';
                            });
                        })
                    );

                    var totalWidth = 0, maxHeight = 0;
                    images.forEach(function (img, i) {
                        totalWidth += img ? img.naturalWidth : SPACE_W;
                        if (i < images.length - 1) totalWidth += GAP;
                        if (img && img.naturalHeight > maxHeight) maxHeight = img.naturalHeight;
                    });

                    var canvas = document.createElement('canvas');
                    canvas.width  = totalWidth;
                    canvas.height = maxHeight;
                    var ctx = canvas.getContext('2d');

                    var x = 0;
                    images.forEach(function (img, i) {
                        if (img) ctx.drawImage(img, x, Math.round((maxHeight - img.naturalHeight) / 2));
                        x += img ? img.naturalWidth : SPACE_W;
                        if (i < images.length - 1) x += GAP;
                    });

                    return canvas;
                },

                downloadLogo: async function () {
                    try {
                        var canvas = await this.buildCanvas();
                        if (!canvas) return;
                        var a = document.createElement('a');
                        a.href     = canvas.toDataURL('image/png', 1.0);
                        a.download = this.text.replace(/[^a-zA-Z0-9]/g, '_') + '.png';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                    } catch (e) {
                        lgToast('error', e.message || 'Could not generate logo.');
                    }
                },

                useLogo: async function () {
                    var self = this;
                    try {
                        var canvas = await this.buildCanvas();
                        if (!canvas) return;

                        canvas.toBlob(async function (blob) {
                            var filename = self.text.replace(/[^a-zA-Z0-9]/g, '_') + '_logo.png';
                            var formData = new FormData();
                            formData.append('logo', blob, filename);

                            try {
                                var response = await fetch('{{ route('store.generated-logo') }}', {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                    body: formData
                                });
                                var data = await response.json();
                                if (data.success) {
                                    lgToast('success', data.message);
                                    setTimeout(function () { window.location.href = '{{ url()->current() }}'; }, 1200);
                                } else {
                                    lgToast('error', data.message || 'Something went wrong.');
                                }
                            } catch (fetchErr) {
                                lgToast('error', 'Upload failed: ' + (fetchErr.message || 'network error'));
                            }
                        }, 'image/png');
                    } catch (e) {
                        lgToast('error', e.message || 'Could not upload logo.');
                    }
                },

                selectFont: function (font) {
                    this.fontType = font;
                }
            };
        }
    </script>
</x-app-layout>
