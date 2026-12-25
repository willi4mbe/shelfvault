import { prepareZXingModule, readBarcodes } from 'zxing-wasm/reader';
import wasmUrl from 'zxing-wasm/reader/zxing_reader.wasm?url';

const FRAME_INTERVAL_MS = 110;

const options = {
    formats: ['EAN13', 'EAN8', 'UPCA', 'UPCE'],
    tryHarder: true,
    tryRotate: true,
    tryInvert: false,
    maxNumberOfSymbols: 1,
};

/** The decoder is served by this ShelfVault, never by a CDN, so scanning works on a closed network. */
function loadDecoder() {
    return prepareZXingModule({
        overrides: { locateFile: (path, prefix) => (path.endsWith('.wasm') ? wasmUrl : prefix + path) },
        fireImmediately: true,
    });
}

export async function startBarcodeCamera(video, onCode, isActive) {
    const decoder = loadDecoder();
    const stream = await navigator.mediaDevices.getUserMedia({
        audio: false,
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
    });
    const track = stream.getVideoTracks()[0];
    let running = true;

    const stop = () => {
        running = false;
        stream.getTracks().forEach((entry) => entry.stop());
        video.srcObject = null;
    };

    if (! isActive()) {
        stop();

        return null;
    }

    try {
        video.srcObject = stream;
        await video.play();
        await decoder;
    } catch (error) {
        stop();
        throw error;
    }

    // Close-up focus matters more than anything else for barcodes; phones without it ignore this.
    if (track.getCapabilities?.().focusMode?.includes('continuous')) {
        track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
    }

    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });

    const scan = async () => {
        if (! running) {
            return;
        }

        // Read the size every time: it changes when the phone is turned.
        const { videoWidth: width, videoHeight: height } = video;

        if (width > 0 && height > 0) {
            canvas.width = width;
            canvas.height = height;
            context.drawImage(video, 0, 0);

            try {
                const [result] = await readBarcodes(context.getImageData(0, 0, width, height), options);

                if (running && result?.text) {
                    onCode(result.text);
                }
            } catch {
                // One unreadable frame is normal: try the next.
            }
        }

        setTimeout(scan, FRAME_INTERVAL_MS);
    };

    scan();

    return {
        stop,
        hasTorch: Boolean(track.getCapabilities?.().torch),
        setTorch: (on) => track.applyConstraints({ advanced: [{ torch: on }] }),
    };
}
