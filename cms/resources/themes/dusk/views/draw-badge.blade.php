<x-app-layout>
    @push('title', __('Badge Generator'))

    <script>
    const translations = {
        missing_fields: @json(__('Please fill in the badge name, description, and draw something on the canvas.')),
        invalid_content: @json(__('Badge name and description cannot contain URLs.')),
        invalid_file_type: @json(__('Only PNG and GIF files are allowed.'))
    };
    </script>

    <div class="col-span-12 flex flex-col lg:grid grid-cols-4 gap-4" x-data="badgeDrawer({ priceSol: {{ $priceSol }}, treasury: @js($treasury), wallet: @js($wallet), solPrice: @js($solPrice), isAdmin: {{ $isAdmin ? 'true' : 'false' }} })">
        <x-content.content-card icon="hotel-icon" classes="border dark:border-gray-900 col-span-3">
            <x-slot:title>
                {{ __('Badge Drawer') }}
            </x-slot:title>

            <x-slot:under-title>
                {{ __('Draw your very own badge') }}
            </x-slot:under-title>

            <div class="px-2 text-sm dark:text-gray-200">
                @if ($folderError)
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <strong class="font-bold">Error:</strong>
                        <span class="block sm:inline">{{ $errorMessage }}</span>
                    </div>
                @endif
                <div class="flex flex-col gap-6">
                    <div class="flex flex-col gap-2">
                        <div class="flex flex-col md:flex-row flex-wrap gap-4 justify-between">
                            <button @click="toggleCopyMode" :aria-pressed="copyMode" aria-label="{{ __('Toggle copy color mode') }}" class="flex items-center justify-center font-medium gap-2 flex-1 border-2 border-black rounded badge-drawer-button text-black dark:text-white">
                                {{ __('Copy color:') }}
                                <i class="fa-solid fa-eye-dropper"></i>
                            </button>
                            <button @click="toggleEraseMode" :aria-pressed="eraseMode" aria-label="{{ __('Toggle erase mode') }}" class="flex items-center justify-center font-medium gap-2 flex-1 border-2 border-black rounded badge-drawer-button text-black dark:text-white">
                                {{ __('Erase mode:') }}
                                <i class="fa-solid fa-eraser"></i>
                            </button>
                            <button  @click="$refs.fileInput.click()" aria-label="{{ __('Import a picture for your badge') }}" class="flex items-center justify-center font-medium gap-2 flex-1 border-2 border-black rounded badge-drawer-button text-black dark:text-white">
                                {{ __('Import Picture:') }}
                                <i class="fa-solid fa-file-import"></i>
                            </button>
                            <button  @click="showGrid = !showGrid" :aria-pressed="showGrid" aria-label="{{ __('Toggle grid visibility') }}" class="flex items-center justify-center font-medium gap-2 flex-1 border-2 border-black rounded badge-drawer-button text-black dark:text-white">
                                {{ __('Show Grid:') }}    
                                <i class="fa-solid fa-table-cells"></i>
                            </button>
                        </div>
                    </div>
                    <input type="file" accept="image/png,image/gif" x-ref="fileInput" style="display:none;" @change="importImage($event)">
                    <div class="flex flex-col md:flex-row gap-4 md:gap-8 items-start">
                        <div class="checkerboard w-full max-w-[640px] mx-auto aspect-square relative">
                            <div id="guide" x-ref="guide"></div>
                            <canvas width="40" height="40" x-ref="canvas" class="w-full h-full border border-gray-300 dark:border-gray-700" style="image-rendering: pixelated; background: transparent;" role="img" aria-label="{{ __('Badge drawing area') }}"></canvas>
                        </div>
                    </div>
                    <div class="flex flex-col md:flex-row flex-wrap gap-4 justify-between">
                        <div class="flex flex-col gap-2 flex-1">
                            <p class="font-semibold mb-1 dark:text-gray-100">{{ __('Choose Color') }}</p>
                            <div class="flex items-center gap-2 w-full">
                                <div @click="$refs.colorInput.click()" class="w-12 h-12 !p-0 border-2 border-black rounded badge-drawer-button cursor-pointer flex items-center justify-center relative">
                                    <i class="fa-solid fa-fill-drip fa-lg text-black"></i>
                                    <input type="color" id="colorInput" x-ref="colorInput" x-model="color" class="absolute opacity-0 w-full h-full cursor-pointer top-0 left-0" @input="color = $event.target.value" >
                                </div>
                                <div :style="'background-color: ' + color" class="!w-full !max-w-none !h-12 badge-drawer-palette"></div>
                            </div>
                            
                            <div class="flex flex-col gap-2 flex-1">
                                <p class="font-semibold mb-1 dark:text-gray-100">{{ __('Recent color') }}</p>
                                <div class="flex items-center flex-wrap gap-x-2 mx-auto w-full gap-y-2">
                                    <template x-for="col in recentColors" :key="col">
                                        <div @click="color = col; eraseMode = false" :style="'background-color: ' + col" class="badge-drawer-palette"></div>
                                    </template>
                                    <template x-for="i in (12 - recentColors.length)" :key="'empty-' + i">
                                        <div class="badge-drawer-palette"></div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2 flex-1">
                            <p class="font-semibold mb-1 dark:text-gray-100">{{ __('Palette') }}</p>
                            <div class="flex items-center flex-wrap gap-x-2 mx-auto w-full gap-y-2">
                                <template x-for="col in colors">
                                    <div @click="color = col; eraseMode = false" :style="'background-color: ' + col" class="badge-drawer-palette"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col md:flex-row gap-4 justify-between">
                        <button type="button" @click="clearBoard" class="w-full rounded bg-red-600 hover:bg-red-700 text-white p-2 border-2 border-red-500 transition ease-in-out duration-150 font-semibold">{{ __('Clear All') }}</button>
                        <button type="button" @click="generateCanvas('download')" class="w-full rounded bg-[#eeb425] text-white p-2 border-2 border-yellow-400 transition ease-in-out duration-200 hover:bg-[#d49f1c] font-semibold"> {{ __('Download badge') }} </button>
                    </div>
                </div>
            </div>
        </x-content.content-card>
        <x-content.content-card icon="hotel-icon" classes="border dark:border-gray-900 col-span-1 h-max">
            <x-slot:title>
                {{ __('Badge Drawer Details') }}
            </x-slot:title>

            <x-slot:under-title>
                {{ __('My Badge Details') }}
            </x-slot:under-title>

            <div class="px-2 text-sm">
                <div class="flex flex-col gap-3">
                    <h3 class="font-semibold dark:text-gray-100">{{ __('Preview') }}</h3>
                    <div id="avatarbox" class="mx-auto">
                        <div class="username"
                            style="font-size: 12px;margin-top: 13px;margin-left: 30px;color: #FFF;">
                            {{ auth()->user()->username}}
                        </div>
                        <div class="avatara"
                            style="float: left;background: url('{{ setting('avatar_imager') }}{{ auth()->user()->look}}&direction=4&head_direction=3') no-repeat;width: 60px;height: 120px;margin-left: 15px;margin-top: 10px;">
                        </div>
                        <div class="preview" style='float: left;margin-left: 15px;margin-top: 7px;'>
                            <canvas width="40" height="40" x-ref="previewCanvas" style="image-rendering: pixelated; background: transparent; role="img" aria-label="Badge preview""></canvas>
                        </div>
                    </div>
                    <div class="">
                        <label for="badgeName" class="font-semibold dark:text-gray-100">{{ __('Badge Name:') }}</label>
                        <input type="text" id="badgeName" x-model="badgeName" maxlength="24" class="mt-1 focus:ring-0 border-4 border-gray-200 rounded bg-white text-gray-900 placeholder-gray-400 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200 focus:border-[#eeb425] w-full">
                    </div>
                    <div class="mt-2">
                        <label for="badgeDescription" class="font-semibold mb-4 dark:text-gray-100">{{ __('Badge Description:') }}</label>
                        <input type="text" id="badgeDescription" x-model="badgeDescription" maxlength="255" class="mt-1 focus:ring-0 border-4 border-gray-200 rounded bg-white text-gray-900 placeholder-gray-400 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200 focus:border-[#eeb425] w-full">
                    </div>
                    <button type="button" x-text="buttonText" @click="buyBadge" class="badge-buy-btn w-full rounded text-white p-2 border-2 transition ease-in-out duration-150 font-semibold" :class="isValid ? 'cursor-pointer' : 'cursor-not-allowed'" :disabled="!isValid || {{ $folderError ? 'true' : 'false' }}"></button>
                </div>
            </div>
        </x-content.content-card>
    </div>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <script src="{{ asset('js/gif/gif.js') }}"></script>

    {{-- Solana payment (Phantom) — @solana/web3.js needs Node's Buffer/global; polyfill before it loads. --}}
    <script src="https://bundle.run/buffer@6.0.3"></script>
    <script>
        window.global = window.global || window;
        window.Buffer = window.Buffer || (window.buffer && window.buffer.Buffer);
    </script>
    <script src="https://unpkg.com/@solana/web3.js@1.95.3/lib/index.iife.min.js"></script>

    <script>
        function badgeDrawer({ priceSol, treasury, wallet, solPrice, isAdmin }) {
            return {
                priceSol: priceSol,
                treasury: treasury,
                wallet: wallet,
                solPrice: solPrice,
                isAdmin: isAdmin,
                color: '#000000',
                recentColors: [],
                eraseMode: false,
                copyMode: false,
                showGrid: true,
                isDrawing: false,
                cellSideCount: 40,
                colorHistory: {},
                badgeName: '',
                badgeDescription: '',
                canBuy: true,
                buttonText: `{{ __('Buy Badge') }} (${priceSol} SOL)`,
                drawingContext: null,
                previewContext: null,
                guide: null,
                canvas: null,
                previewCanvas: null,
                colors: [
                    '#000000', '#FFFFFF', '#808080', '#C0C0C0', '#FF0000', '#800000',
                    '#FFFF00', '#808000', '#00FF00', '#008000', '#00FFFF', '#008080',
                    '#0000FF', '#000080', '#FF00FF', '#800080', '#FF4500', '#FFA500',
                    '#FFD700', '#F0E68C', '#90EE90', '#98FB98', '#AFEEEE', '#ADD8E6',
                    '#87CEFA', '#6495ED', '#DDA0DD', '#EE82EE', '#A52A2A', '#D2691E',
                    '#CD853F', '#F4A460', '#FFC0CB', '#9370DB', '#228B22', '#20B2AA'
                ],

                get isValid() {
                    return this.badgeName.trim().length > 0 && this.badgeName.trim().length <= 24 && this.badgeDescription.trim().length > 0 && this.badgeDescription.trim().length <= 255 && Object.keys(this.colorHistory).length > 0 && !this.badgeName.match(/https?:\/\/|www\./i) && !this.badgeDescription.match(/https?:\/\/|www\./i) && this.canBuy;
                },

                init() {
                    this.buttonText = this.defaultButtonText();
                    this.canvas = this.$refs.canvas;
                    this.previewCanvas = this.$refs.previewCanvas;
                    this.guide = this.$refs.guide;
                    this.drawingContext = this.canvas.getContext('2d');
                    this.previewContext = this.previewCanvas.getContext('2d');

                    // Get actual rendered size of the canvas
                    const canvasWidth = this.canvas.clientWidth;
                    const cellSize = canvasWidth / this.cellSideCount;

                    // Setup the guide with dynamic grid lines using gradients (no borders, no child divs)
                    this.guide.style.width = `${canvasWidth}px`;
                    this.guide.style.height = `${canvasWidth}px`;

                    // Clear any existing children (no longer needed)
                    this.guide.innerHTML = '';

                    // Determine border color based on dark mode
                    const isDark = document.documentElement.classList.contains('dark');
                    const borderColor = isDark ? '#fff' : '#4b5563'; // gray-700

                    // Set grid lines as background gradients
                    this.guide.style.backgroundImage = `
                        repeating-linear-gradient(to bottom, ${borderColor} 0px 1px, transparent 1px ${cellSize}px),
                        repeating-linear-gradient(to right, ${borderColor} 0px 1px, transparent 1px ${cellSize}px)
                    `;

                    // Watch for grid toggle (use block instead of grid)
                    this.$watch('showGrid', (value) => {
                        this.guide.style.display = value ? 'block' : 'none';
                    });

                    // Make checkerboard dynamic and aligned to cellSize
                    const checkerboardEl = this.$el.querySelector('.checkerboard');
                    let bgColor, checkColor;
                    if (isDark) {
                        bgColor = '#1a1a1a';
                        checkColor = '#2a2a2a';
                    } else {
                        bgColor = '#fff';
                        checkColor = '#eee';
                    }
                    const checkUnit = cellSize / 2; // Half cell for finer checks (2x2 per cell)
                    checkerboardEl.style.backgroundColor = bgColor;
                    checkerboardEl.style.backgroundImage = `
                        linear-gradient(45deg, ${checkColor} 25%, transparent 25%),
                        linear-gradient(-45deg, ${checkColor} 25%, transparent 25%),
                        linear-gradient(45deg, transparent 75%, ${checkColor} 75%),
                        linear-gradient(-45deg, transparent 75%, ${checkColor} 75%)
                    `;
                    checkerboardEl.style.backgroundSize = `${checkUnit * 2}px ${checkUnit * 2}px`;
                    checkerboardEl.style.backgroundPosition = `0 0, 0 ${checkUnit}px, ${checkUnit}px -${checkUnit}px, -${checkUnit}px 0px`;

                    // Watch for erase/copy toggle
                    this.$watch('eraseMode', (value) => {
                        if (value) this.copyMode = false;
                    });
                    this.$watch('copyMode', (value) => {
                        if (value) this.eraseMode = false;
                    });

                    // Mouse events
                    this.canvas.addEventListener('mousedown', this.handleMousedown.bind(this));
                    this.canvas.addEventListener('mousemove', this.handleMousemove.bind(this));
                    this.canvas.addEventListener('mouseup', () => { this.isDrawing = false; });
                    this.canvas.addEventListener('mouseleave', () => { this.isDrawing = false; });

                    // Touch events
                    this.canvas.addEventListener('touchstart', this.handleTouchstart.bind(this));
                    this.canvas.addEventListener('touchmove', this.handleTouchmove.bind(this));
                    this.canvas.addEventListener('touchend', () => { this.isDrawing = false; });
                    this.canvas.addEventListener('touchcancel', () => { this.isDrawing = false; });

                    // Initial preview
                    this.updatePreview();
                },

                toggleCopyMode() {
                    this.copyMode = !this.copyMode;
                    if (this.copyMode) {
                        this.eraseMode = false;
                    }
                },

                toggleEraseMode() {
                    this.eraseMode = !this.eraseMode;
                    if (this.eraseMode) {
                        this.copyMode = false;
                    }
                },

                handleMousedown(e) {
                    if (e.button !== 0) return;

                    const canvasBoundingRect = this.canvas.getBoundingClientRect();
                    const scaleX = this.canvas.width / canvasBoundingRect.width;
                    const scaleY = this.canvas.height / canvasBoundingRect.height;
                    const x = (e.clientX - canvasBoundingRect.left) * scaleX;
                    const y = (e.clientY - canvasBoundingRect.top) * scaleY;
                    const cellX = Math.floor(x);
                    const cellY = Math.floor(y);
                    const currentColor = this.colorHistory[`${cellX}_${cellY}`];

                    if (this.copyMode) {
                        if (currentColor) {
                            this.color = currentColor;
                            this.copyMode = false;
                        }
                    } else if (e.ctrlKey) {
                        if (currentColor) {
                            this.color = currentColor;
                        }
                    } else {
                        this.paintCell(cellX, cellY);
                        this.isDrawing = true;
                    }
                },

                handleMousemove(e) {
                    if (!this.isDrawing) return;

                    const canvasBoundingRect = this.canvas.getBoundingClientRect();
                    const scaleX = this.canvas.width / canvasBoundingRect.width;
                    const scaleY = this.canvas.height / canvasBoundingRect.height;
                    const x = (e.clientX - canvasBoundingRect.left) * scaleX;
                    const y = (e.clientY - canvasBoundingRect.top) * scaleY;
                    const cellX = Math.floor(x);
                    const cellY = Math.floor(y);

                    this.paintCell(cellX, cellY);
                },

                handleTouchstart(e) {
                    e.preventDefault();
                    const touch = e.touches[0];
                    const canvasBoundingRect = this.canvas.getBoundingClientRect();
                    const scaleX = this.canvas.width / canvasBoundingRect.width;
                    const scaleY = this.canvas.height / canvasBoundingRect.height;
                    const x = (touch.clientX - canvasBoundingRect.left) * scaleX;
                    const y = (touch.clientY - canvasBoundingRect.top) * scaleY;
                    const cellX = Math.floor(x);
                    const cellY = Math.floor(y);
                    const currentColor = this.colorHistory[`${cellX}_${cellY}`];

                    if (this.copyMode) {
                        if (currentColor) {
                            this.color = currentColor;
                            this.copyMode = false;
                        }
                    } else {
                        this.paintCell(cellX, cellY);
                        this.isDrawing = true;
                    }
                },

                handleTouchmove(e) {
                    e.preventDefault();
                    if (!this.isDrawing) return;
                    const touch = e.touches[0];
                    const canvasBoundingRect = this.canvas.getBoundingClientRect();
                    const scaleX = this.canvas.width / canvasBoundingRect.width;
                    const scaleY = this.canvas.height / canvasBoundingRect.height;
                    const x = (touch.clientX - canvasBoundingRect.left) * scaleX;
                    const y = (touch.clientY - canvasBoundingRect.top) * scaleY;
                    const cellX = Math.floor(x);
                    const cellY = Math.floor(y);

                    this.paintCell(cellX, cellY);
                },

                importImage(e) {
                    const file = e.target.files[0];
                    if (!file) return;

                    if (!['image/png', 'image/gif'].includes(file.type)) {
                        alert(translations.invalid_file_type);
                        return;
                    }

                    if (!confirm('Import image and overwrite the canvas?')) {
                        e.target.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = (event) => {
                        const img = new Image();
                        img.onerror = () => {
                            alert('Invalid image format. Please upload a valid PNG or GIF file.');
                            e.target.value = '';
                        };
                        img.onload = () => {
                            const tempCanvas = document.createElement('canvas');
                            tempCanvas.width = this.cellSideCount;
                            tempCanvas.height = this.cellSideCount;
                            const tempContext = tempCanvas.getContext('2d');
                            tempContext.drawImage(img, 0, 0, this.cellSideCount, this.cellSideCount);

                            // Binarize alpha to avoid semi-transparent pixels
                            const imageData = tempContext.getImageData(0, 0, this.cellSideCount, this.cellSideCount);
                            for (let i = 0; i < imageData.data.length; i += 4) {
                                const a = imageData.data[i + 3];
                                if (a < 128) {
                                    imageData.data[i + 3] = 0;
                                } else {
                                    imageData.data[i + 3] = 255;
                                }
                            }
                            tempContext.putImageData(imageData, 0, 0);

                            // Clear the board
                            this.drawingContext.clearRect(0, 0, this.canvas.width, this.canvas.height);
                            this.colorHistory = {};

                            // Draw the resized image
                            this.drawingContext.drawImage(tempCanvas, 0, 0);

                            // Update colorHistory
                            const importedImageData = this.drawingContext.getImageData(0, 0, this.cellSideCount, this.cellSideCount);
                            for (let y = 0; y < this.cellSideCount; y++) {
                                for (let x = 0; x < this.cellSideCount; x++) {
                                    const index = (y * this.cellSideCount + x) * 4;
                                    const r = importedImageData.data[index];
                                    const g = importedImageData.data[index + 1];
                                    const b = importedImageData.data[index + 2];
                                    const a = importedImageData.data[index + 3];
                                    if (a > 0) {
                                        const hexColor = this.rgbToHex(r, g, b);
                                        this.colorHistory[`${x}_${y}`] = hexColor;
                                        // Add to recentColors
                                        if (!this.recentColors.includes(hexColor)) {
                                            this.recentColors.unshift(hexColor);
                                            if (this.recentColors.length > 12) {
                                                this.recentColors = this.recentColors.slice(0, 12);
                                            }
                                        }
                                    }
                                }
                            }

                            this.updatePreview();
                        };
                        img.src = event.target.result;
                    };
                    reader.readAsDataURL(file);
                },

                rgbToHex(r, g, b) {
                    r = Math.round(r);
                    g = Math.round(g);
                    b = Math.round(b);
                    return '#' + ((1 << 24) | (r << 16) | (g << 8) | b).toString(16).slice(1).toUpperCase();
                },

                paintCell(cellX, cellY) {
                    if (this.eraseMode) {
                        this.drawingContext.clearRect(cellX, cellY, 1, 1);
                        delete this.colorHistory[`${cellX}_${cellY}`];
                    } else {
                        this.drawingContext.fillStyle = this.color;
                        this.drawingContext.fillRect(cellX, cellY, 1, 1);
                        this.colorHistory[`${cellX}_${cellY}`] = this.color;
                        // Add to recentColors only when painting
                        if (!this.recentColors.includes(this.color)) {
                            this.recentColors.unshift(this.color);
                            if (this.recentColors.length > 12) {
                                this.recentColors = this.recentColors.slice(0, 12);
                            }
                        }
                    }
                    this.updatePreview();
                },

                clearBoard() {
                    if (!confirm('Clear the entire board?')) return;
                    this.drawingContext.clearRect(0, 0, this.canvas.width, this.canvas.height);
                    this.colorHistory = {};
                    this.recentColors = []; // Clear recent colors as well
                    this.updatePreview();
                },

                updatePreview() {
                    this.previewContext.clearRect(0, 0, this.previewCanvas.width, this.previewCanvas.height);
                    this.previewContext.drawImage(this.canvas, 0, 0);
                },

                generateGifBlob() {
                    return new Promise((resolve) => {
                        // Get image data to find used colors
                        const imageData = this.drawingContext.getImageData(0, 0, this.canvas.width, this.canvas.height);
                        let usedColors = new Set();
                        for (let y = 0; y < this.canvas.height; y++) {
                            for (let x = 0; x < this.canvas.width; x++) {
                                const idx = (y * this.canvas.width + x) * 4;
                                if (imageData.data[idx + 3] > 0) { // Only consider opaque pixels
                                    const r = imageData.data[idx];
                                    const g = imageData.data[idx + 1];
                                    const b = imageData.data[idx + 2];
                                    usedColors.add((r << 16) | (g << 8) | b); // Store as integer for efficiency
                                }
                            }
                        }

                        // Find an unused color for transparency placeholder, starting from 0xFF00FF
                        let transColor = 0xFF00FF;
                        while (usedColors.has(transColor)) {
                            transColor = (transColor + 1) % 0x1000000; // Increment and wrap around (unlikely to loop much)
                        }
                        const transHex = '#' + transColor.toString(16).padStart(6, '0').toUpperCase();

                        const tempCanvas = document.createElement('canvas');
                        tempCanvas.width = this.canvas.width;
                        tempCanvas.height = this.canvas.height;
                        const tempContext = tempCanvas.getContext('2d');
                        tempContext.fillStyle = transHex; // Use the dynamic placeholder
                        tempContext.fillRect(0, 0, tempCanvas.width, tempCanvas.height);
                        tempContext.drawImage(this.canvas, 0, 0);

                        const gif = new GIF({
                            workers: 2,
                            quality: 10,
                            workerScript: '{{ asset('js/gif/gif.worker.js') }}', // Local worker script
                            width: this.canvas.width,
                            height: this.canvas.height,
                            transparent: transColor // Use the dynamic integer value
                        });

                        gif.addFrame(tempCanvas);

                        gif.on('finished', (blob) => {
                            resolve(blob);
                        });

                        gif.render();
                    });
                },

                async generateCanvas(action) {
                    const blob = await this.generateGifBlob();

                    if (action === 'download') {
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = 'badge.gif';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        URL.revokeObjectURL(url);
                    }
                },

                defaultButtonText() {
                    return this.isAdmin ? `{{ __('Create Badge (Free)') }}` : `{{ __('Buy Badge') }} (${this.priceSol} SOL)`;
                },

                async createFreeBadge() {
                    if (Object.keys(this.colorHistory).length === 0 || !this.badgeName.trim() || !this.badgeDescription.trim()) {
                        alert(translations.missing_fields);
                        return;
                    }
                    if (this.badgeName.match(/https?:\/\/|www\./i) || this.badgeDescription.match(/https?:\/\/|www\./i)) {
                        alert(translations.invalid_content);
                        return;
                    }
                    if (!this.canBuy) return;

                    this.canBuy = false;
                    const reset = (msg) => { if (msg) alert(msg); this.canBuy = true; this.buttonText = this.defaultButtonText(); };

                    try {
                        this.buttonText = 'Creating badge...';
                        const blob = await this.generateGifBlob();
                        const base64data = await new Promise((resolve) => {
                            const r = new FileReader();
                            r.onloadend = () => resolve(r.result);
                            r.readAsDataURL(blob);
                        });

                        const res = await fetch('{{ route('badge.free') }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            body: JSON.stringify({ badge_data: base64data, badge_name: this.badgeName, badge_description: this.badgeDescription })
                        }).then(r => r.json());

                        if (res.error) { reset(res.error); return; }
                        if (res.status === 'granted') {
                            alert('Badge created! It has been added to your inventory - reload the hotel if you are logged in to see it.');
                            this.canBuy = true;
                            this.buttonText = this.defaultButtonText();
                            return;
                        }
                        reset(res.message || 'Something went wrong saving your badge.');
                    } catch (e) {
                        reset('Failed to create badge: ' + (e.message || e));
                    }
                },

                async buyBadge() {
                    if (this.isAdmin) { return this.createFreeBadge(); }

                    if (Object.keys(this.colorHistory).length === 0 || !this.badgeName.trim() || !this.badgeDescription.trim()) {
                        alert(translations.missing_fields);
                        return;
                    }
                    if (this.badgeName.match(/https?:\/\/|www\./i) || this.badgeDescription.match(/https?:\/\/|www\./i)) {
                        alert(translations.invalid_content);
                        return;
                    }
                    if (!this.canBuy) return;

                    const phantom = window.solana;
                    if (!phantom || !phantom.isPhantom) {
                        alert('Phantom wallet not detected. Install the Phantom browser extension and refresh.');
                        return;
                    }
                    if (typeof window.Buffer === 'undefined' || !window.solanaWeb3) {
                        alert('The Solana payment library is still loading. Please wait a moment and try again.');
                        return;
                    }
                    if (!this.wallet) {
                        alert('Your account has no linked Solana wallet.');
                        return;
                    }

                    this.canBuy = false;
                    const reset = (msg) => { if (msg) alert(msg); this.canBuy = true; this.buttonText = this.defaultButtonText(); };

                    try {
                        this.buttonText = 'Connecting wallet...';
                        const resp = await phantom.connect();
                        const walletAddr = resp.publicKey.toString();
                        if (walletAddr !== this.wallet) {
                            reset('This Phantom wallet does not match your account wallet. Connect the wallet you logged in with.');
                            return;
                        }

                        this.buttonText = 'Preparing badge...';
                        const blob = await this.generateGifBlob();
                        const base64data = await new Promise((resolve) => {
                            const r = new FileReader();
                            r.onloadend = () => resolve(r.result);
                            r.readAsDataURL(blob);
                        });

                        this.buttonText = 'Creating payment...';
                        const intent = await fetch('{{ route('badge.intent') }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            body: JSON.stringify({ badge_data: base64data, badge_name: this.badgeName, badge_description: this.badgeDescription })
                        }).then(r => r.json());
                        if (intent.error) { reset(intent.error); return; }

                        const web3 = window.solanaWeb3;
                        const tx = new web3.Transaction();
                        const ix = web3.SystemProgram.transfer({
                            fromPubkey: new web3.PublicKey(walletAddr),
                            toPubkey:   new web3.PublicKey(intent.treasury),
                            lamports:   intent.lamports,
                        });
                        ix.keys.push({ pubkey: new web3.PublicKey(intent.reference), isSigner: false, isWritable: false });
                        tx.add(ix);
                        tx.feePayer = new web3.PublicKey(walletAddr);
                        tx.recentBlockhash = intent.blockhash;

                        this.buttonText = `Approve ${intent.sol} SOL in wallet...`;
                        await phantom.signAndSendTransaction(tx);

                        this.buttonText = 'Confirming payment...';
                        for (let i = 0; i < 40; i++) {
                            await new Promise(r => setTimeout(r, 3000));
                            const v = await fetch('{{ route('badge.verify') }}', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                body: JSON.stringify({ intent_id: intent.intent_id })
                            }).then(r => r.json());
                            if (v.status === 'granted') {
                                alert('Payment confirmed! Your badge has been added to your inventory - reload the hotel if you are logged in to see it.');
                                this.canBuy = true;
                                this.buttonText = this.defaultButtonText();
                                return;
                            }
                            if (v.status === 'invalid') { reset('Payment could not be validated: ' + (v.message || '')); return; }
                            if (v.status === 'expired') { reset('This purchase expired before confirmation. Please try again.'); return; }
                            if (v.status === 'error')   { reset(v.message || 'Something went wrong saving your badge.'); return; }
                        }
                        reset('Still confirming - if SOL left your wallet, your badge will be saved shortly.');
                    } catch (e) {
                        reset('Payment cancelled or failed: ' + (e.message || e));
                    }
                }
            }
        }
    </script>

    <style>
        /* Solana Hotel: Buy Badge button in the landing "Connect Wallet" lilac (--lilac / --lilac-deep). */
        .badge-buy-btn { background-color: #AB9FF2; border-color: #8a78e0; }
        .badge-buy-btn:hover:not(:disabled) { background-color: #8a78e0; }
        #canvas {
            cursor: pointer;
        }
        #guide {
            display: block;
            pointer-events: none;
            position: absolute;
            top: 0;
            left: 0;
            background-repeat: repeat;
        }
        .checkerboard {
        }
        .dark .checkerboard {
        }
        input[type="color"] {
            position: absolute;
            top: auto;
            left: auto;
            bottom: 0;
            right: 0;
            transform: translateY(100%);
        }
        #avatarbox {
            background: url('/assets/images/badgecreator/avatarbox.png');
            width: 199px;
            height: 180px;
            float: right;
        }
        .tint-red {
            filter: invert(21%) sepia(87%) saturate(4855%) hue-rotate(346deg) brightness(91%) contrast(92%);
        }
    </style>
</x-app-layout>