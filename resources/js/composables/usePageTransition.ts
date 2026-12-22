import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const isNavigating = ref(false);
const targetUrl = ref('');
let thresholdTimer: ReturnType<typeof setTimeout> | null = null;
let isInitialized = false;

/**
 * Composable untuk menangani transisi navigasi instan (Optimistic Instant Navigation)
 * dengan Adaptive Skeleton Loading kontekstual tanpa reload browser dan tanpa prefetch mubazir.
 */
export function usePageTransition() {
    if (!isInitialized) {
        isInitialized = true;

        const resetTransition = () => {
            if (thresholdTimer) {
                clearTimeout(thresholdTimer);
                thresholdTimer = null;
            }
            isNavigating.value = false;
            targetUrl.value = '';
        };

        router.on('start', (event) => {
            // Hanya aktifkan skeleton untuk navigasi GET biasa (bukan submit form POST/PUT/DELETE)
            const method = (event.detail.visit.method || 'get').toLowerCase();
            if (method !== 'get') {
                return;
            }

            const rawUrl = event.detail.visit.url;
            let path = '';
            if (typeof rawUrl === 'string') {
                path = rawUrl;
            } else if (
                rawUrl &&
                typeof rawUrl === 'object' &&
                'pathname' in rawUrl
            ) {
                path = (rawUrl as any).pathname || '';
            } else if (rawUrl) {
                path = String(rawUrl);
            }

            // Ekstrak pathname bersih (hilangkan query string & hash)
            try {
                if (typeof window !== 'undefined' && window.location) {
                    const parsed = new URL(path, window.location.origin);
                    path = parsed.pathname;
                } else {
                    path = path.split('?')[0].split('#')[0];
                }
            } catch {
                path = path.split('?')[0].split('#')[0];
            }

            // Normalisasi trailing slash agar "/admin/users" dan "/admin/users/" konsisten
            const normalize = (p: string) => p.replace(/\/+$/, '') || '/';
            const cleanTargetPath = normalize(path);
            const cleanCurrentPath =
                typeof window !== 'undefined' && window.location
                    ? normalize(window.location.pathname)
                    : '';

            // Jika navigasi berada di halaman yang SAMA (misalnya live search, filter dropdown, pagination, atau perubahan query param),
            // jangan aktifkan full-page skeleton agar form filter dan header halaman tidak hilang/berkedip.
            if (cleanTargetPath === cleanCurrentPath) {
                return;
            }

            targetUrl.value = path;

            // Flicker-free threshold: Jika server merespons < 60ms, jangan tampilkan skeleton agar tidak berkedip
            if (thresholdTimer) {
                clearTimeout(thresholdTimer);
            }
            thresholdTimer = setTimeout(() => {
                isNavigating.value = true;
            }, 60);
        });

        router.on('finish', resetTransition);
        router.on('cancel', resetTransition);
        router.on('error', resetTransition);
    }

    return {
        isNavigating,
        targetUrl,
    };
}
