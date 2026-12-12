<div class="max-w-3xl mx-auto space-y-6">

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-semibold text-slate-800">Request a change to your record</h2>
        <p class="text-sm text-slate-500 mt-1">
            Send a request to PESO staff. Staff reviews it and makes the change. Your record does not change
            until staff approves. Name, birthdate, and contact number are locked on your profile, so use this
            form to ask for them to be changed.
        </p>
    </div>

    @if (session('status'))
        <div class="rounded-lg px-4 py-3 text-sm text-white bg-blue-600">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">

        {{-- What to change --}}
        <div>
            <label for="field_to_change" class="block text-sm font-medium text-slate-700 mb-1">Field to change</label>
            <select id="field_to_change" wire:model.live="field_to_change"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Select a field</option>
                @foreach ($fields as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('field_to_change') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new_value" class="block text-sm font-medium text-slate-700 mb-1">New value</label>
            @if ($field_to_change === '')
                <p class="text-xs text-slate-500">Choose a field first.</p>
            @elseif ($field_to_change === 'civil_status')
                <select id="new_value" wire:model.live="new_value"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select civil status</option>
                    @foreach (\App\Services\ApplicantFieldRules::CIVIL_STATUSES as $status)
                        <option value="{{ $status }}">{{ $status }}</option>
                    @endforeach
                </select>
            @elseif ($field_to_change === 'birthdate')
                <input id="new_value" type="date" wire:model.live="new_value"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            @else
                <input id="new_value" type="text" wire:model.live="new_value"
                    maxlength="{{ $field_to_change === 'contact_number' ? 11 : 100 }}"
                    placeholder="{{ $field_to_change === 'contact_number' ? 'Example: 09171234567' : 'Type the new value' }}"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            @endif
            <p class="text-xs text-slate-500 mt-1">Write it exactly as it should appear on your record.</p>
            @error('new_value') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>


        <div>
            <label for="reason" class="block text-sm font-medium text-slate-700 mb-1">Reason for the change</label>
            <textarea id="reason" rows="3" wire:model.live="reason"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                placeholder="Example: The spelling on my birth certificate is different."></textarea>
            @error('reason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Face check. wire:ignore keeps the camera and its state from being re-rendered by Livewire. --}}
        <div wire:ignore id="liveness-root" class="rounded-lg border border-slate-200 p-4 space-y-3">
            <p class="text-sm font-medium text-slate-700">Step 1: Face check</p>
            <p class="text-xs text-slate-500">
                Allow camera access. Complete the two actions shown below, then capture your selfie.
            </p>

            <div class="relative w-full max-w-xs mx-auto bg-slate-900 rounded-lg overflow-hidden" style="aspect-ratio: 3 / 4;">
                <video id="lv-video" autoplay playsinline muted class="w-full h-full object-cover"
                    style="transform: scaleX(-1);"></video>
            </div>
            <canvas id="lv-canvas" class="hidden"></canvas>

            <ul id="lv-checks" class="text-sm text-slate-600 space-y-1"></ul>
            <p id="lv-msg" class="text-sm text-slate-600"></p>

            <div class="flex flex-wrap gap-2">
                <button type="button" id="lv-start"
                    class="text-sm font-medium px-4 py-2 rounded-lg bg-slate-800 text-white hover:bg-slate-700 disabled:opacity-50">
                    Start camera
                </button>
                <button type="button" id="lv-capture" disabled
                    class="text-sm font-medium px-4 py-2 rounded-lg text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                    style="background:#1a2035;">
                    Capture selfie
                </button>
            </div>
        </div>

        @if ($selfie)
            <p class="text-sm text-blue-700">Selfie received.</p>
        @endif
        @error('selfie') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

        {{-- Supporting document: regular file input, no camera --}}
        <div>
            <label for="document" class="block text-sm font-medium text-slate-700 mb-1">Supporting document</label>
            <p class="text-xs text-slate-500 mb-2">
                Upload any document that supports the change, such as an ID, birth certificate, or marriage certificate.
                JPG, PNG, or PDF, up to 5 MB.
            </p>
            <input id="document" type="file" wire:model="document" accept=".jpg,.jpeg,.png,.pdf"
                class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
            <div wire:loading wire:target="document" class="text-xs text-slate-500 mt-1">Uploading...</div>
            @if ($document)
                <p class="text-xs text-slate-600 mt-1">Ready: {{ $document->getClientOriginalName() }}</p>
            @endif
            @error('document') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        @error('save') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

        <div class="flex justify-end">
            <button type="submit" wire:loading.attr="disabled"
                class="text-sm font-medium px-5 py-2 rounded-lg text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                style="background:#1a2035;">
                <span wire:loading.remove>Send request</span>
                <span wire:loading>Sending...</span>
            </button>
        </div>
    </form>

    {{-- Past requests --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="text-sm font-semibold text-slate-800 mb-3">Your requests</h3>

        @forelse ($this->requests as $req)
            <div class="border-b border-slate-100 last:border-0 py-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm font-medium text-slate-700">{{ $req->fieldLabel() }}</span>
                    <span @class([
                        'text-xs font-medium px-2.5 py-0.5 rounded-full',
                        'bg-amber-100 text-amber-800' => $req->status === 'pending',
                        'bg-emerald-100 text-emerald-800' => $req->status === 'approved',
                        'bg-red-100 text-red-800' => $req->status === 'rejected',
                    ])>{{ ucfirst($req->status) }}</span>
                </div>
                <p class="text-xs text-slate-500 mt-1">Sent {{ $req->created_at->format('M d, Y') }}</p>
                @if ($req->review_remark)
                    <p class="text-xs text-slate-600 mt-1">Staff remark: {{ $req->review_remark }}</p>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500">You have not sent any requests yet.</p>
        @endforelse
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('liveness-root');
    if (!root || root.dataset.ready === '1') return;
    root.dataset.ready = '1';

    var VISION = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14';
    var MODEL = 'https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task';

    var video = document.getElementById('lv-video');
    var canvas = document.getElementById('lv-canvas');
    var list = document.getElementById('lv-checks');
    var msg = document.getElementById('lv-msg');
    var startBtn = document.getElementById('lv-start');
    var captureBtn = document.getElementById('lv-capture');

    var labels = { blink: 'Blink twice', smile: 'Smile', turn: 'Turn your head left or right' };
    var pool = ['blink', 'smile', 'turn'];

    var landmarker = null, stream = null, running = false;
    var todo = [], doneCount = 0;
    var blinkClosed = false, blinkCount = 0;

    function shuffle(a) {
        for (var i = a.length - 1; i > 0; i--) {
            var j = Math.floor(Math.random() * (i + 1));
            var t = a[i]; a[i] = a[j]; a[j] = t;
        }
        return a;
    }

    function drawChecks() {
        list.innerHTML = '';
        todo.forEach(function (c, i) {
            var li = document.createElement('li');
            li.textContent = (i < doneCount ? '\u2714 ' : '\u2022 ') + labels[c];
            list.appendChild(li);
        });
    }

    function blend(res, name) {
        var cats = (res.faceBlendshapes && res.faceBlendshapes[0]) ? res.faceBlendshapes[0].categories : [];
        for (var i = 0; i < cats.length; i++) {
            if (cats[i].categoryName === name) return cats[i].score;
        }
        return 0;
    }

    function markPassed() {
        doneCount++;
        blinkCount = 0;
        blinkClosed = false;
        drawChecks();
        if (doneCount >= todo.length) {
            captureBtn.disabled = false;
            msg.textContent = 'Good. Now capture your selfie.';
        }
    }

    function evaluate(res) {
        var c = todo[doneCount];

        if (c === 'blink') {
            var avg = (blend(res, 'eyeBlinkLeft') + blend(res, 'eyeBlinkRight')) / 2;
            if (avg > 0.5) {
                blinkClosed = true;                      // eyes closed
            } else if (avg < 0.3 && blinkClosed) {
                blinkClosed = false;                     // eyes opened again = one blink
                blinkCount++;
                if (blinkCount >= 2) markPassed();
            }
        } else if (c === 'smile') {
            var smile = (blend(res, 'mouthSmileLeft') + blend(res, 'mouthSmileRight')) / 2;
            if (smile > 0.6) markPassed();
        } else if (c === 'turn') {
            var lm = res.faceLandmarks[0];
            var ratio = (lm[1].x - lm[234].x) / (lm[454].x - lm[234].x);
            if (ratio < 0.35 || ratio > 0.65) markPassed();
        }
    }

    function loop() {
        if (!running) return;
        if (landmarker && video.readyState >= 2) {
            var res = landmarker.detectForVideo(video, performance.now());
            if (!res.faceLandmarks || res.faceLandmarks.length === 0) {
                msg.textContent = 'No face detected. Look at the camera.';
            } else if (doneCount < todo.length) {
                evaluate(res);
                if (doneCount < todo.length) {
                    msg.textContent = 'Do this: ' + labels[todo[doneCount]];
                }
            }
        }
        requestAnimationFrame(loop);
    }

    async function createLandmarker(vision) {
        var fileset = await vision.FilesetResolver.forVisionTasks(VISION + '/wasm');
        var opts = { runningMode: 'VIDEO', numFaces: 1, outputFaceBlendshapes: true };
        try {
            return await vision.FaceLandmarker.createFromOptions(fileset,
                Object.assign({ baseOptions: { modelAssetPath: MODEL, delegate: 'GPU' } }, opts));
        } catch (e) {
            // Some phones do not support the GPU delegate. Fall back to CPU.
            return await vision.FaceLandmarker.createFromOptions(fileset,
                Object.assign({ baseOptions: { modelAssetPath: MODEL, delegate: 'CPU' } }, opts));
        }
    }

    function stopCamera() {
        running = false;
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        stream = null;
        video.srcObject = null;
    }

    function resetAll() {
        stopCamera();
        todo = []; doneCount = 0; blinkCount = 0; blinkClosed = false;
        list.innerHTML = '';
        msg.textContent = '';
        captureBtn.disabled = true;
        startBtn.disabled = false;
    }

    startBtn.addEventListener('click', async function () {
        startBtn.disabled = true;
        msg.textContent = 'Starting face check...';
        try {
            var vision = await import(VISION);
            landmarker = await createLandmarker(vision);
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            video.srcObject = stream;
            await video.play();

            todo = shuffle(pool.slice()).slice(0, 2);
            doneCount = 0; blinkCount = 0; blinkClosed = false;
            drawChecks();
            msg.textContent = 'Do this: ' + labels[todo[0]];
            running = true;
            requestAnimationFrame(loop);
        } catch (err) {
            stopCamera();
            msg.textContent = 'Could not start the face check. Allow camera access and open this page over HTTPS.';
            startBtn.disabled = false;
        }
    });

    captureBtn.addEventListener('click', function () {
        if (doneCount < todo.length) return;
        // Scale the selfie down to 640px wide. Smaller file, faster upload.
        var scale = Math.min(1, 640 / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        canvas.toBlob(function (blob) {
            stopCamera();
            captureBtn.disabled = true;
            msg.textContent = 'Uploading selfie...';

            // Send the image to Livewire's temporary upload, which the server validates
            var host = root.closest('[wire\\:id]');
            var cmp = window.Livewire.find(host.getAttribute('wire:id'));
            cmp.upload('selfie', new File([blob], 'selfie.jpg', { type: 'image/jpeg' }),
                function () { msg.textContent = 'Selfie captured.'; },
                function () {
                    msg.textContent = 'Upload failed. Start the face check again.';
                    startBtn.disabled = false;
                });
        }, 'image/jpeg', 0.85);
    });

    // After a successful request, reset the camera section for the next time
    window.addEventListener('edit-request-sent', resetAll);
})();
</script>