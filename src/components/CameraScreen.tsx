import React, { useState, useRef, useEffect } from 'react';
import {
  Camera,
  RefreshCw,
  Zap,
  ZapOff,
  Image as ImageIcon,
  X,
  Film,
  Send,
  ShieldCheck,
  AlertCircle,
  CheckCircle2,
  Loader2
} from 'lucide-react';
import type { CandidEvent, FrameStyle, PhotoFilter, PhotoUploadPayload } from '../types';
import { cameraSound } from '../utils/audio';
import { renderFramedPhoto } from '../utils/canvas';
import { dataUrlToBlob } from '../utils/storage';
import confetti from 'canvas-confetti';

interface CameraScreenProps {
  currentEvent: CandidEvent;
  guestName: string;
  setGuestName: (name: string) => void;
  photosRemaining: number;
  onUploadPhoto: (payload: PhotoUploadPayload) => Promise<void>;
  onClose: () => void;
}

type CameraStatus = 'idle' | 'requesting' | 'active' | 'error';

function getCameraErrorMessage(err: unknown): string {
  const name = (err as DOMException)?.name;

  switch (name) {
    case 'NotAllowedError':
    case 'SecurityError':
      return 'Akses kamera ditolak. Izinkan kamera untuk situs ini di pengaturan browser, lalu coba lagi.';
    case 'NotFoundError':
    case 'DevicesNotFoundError':
      return 'Kamera tidak ditemukan. Pastikan perangkat memiliki kamera yang terpasang dan aktif.';
    case 'NotReadableError':
    case 'TrackStartError':
      return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi kamera lain, lalu coba lagi.';
    case 'OverconstrainedError':
    case 'ConstraintNotSatisfiedError':
      return 'Kamera tidak mendukung pengaturan yang diminta. Coba lagi dengan pengaturan default.';
    case 'AbortError':
      return 'Pembukaan kamera dibatalkan. Silakan coba lagi.';
    case 'NotSupportedError':
    case 'TypeError':
      return 'Browser tidak mendukung format kamera ini. Coba browser lain (Chrome/Edge terbaru) atau unggah dari galeri.';
    default:
      return 'Kamera tidak dapat dibuka. Periksa izin kamera di browser, lalu coba lagi.';
  }
}

/**
 * Buka kamera dengan strategi berlapis. Banyak laptop punya lebih dari satu
 * perangkat kamera (mis. kamera bawaan + perangkat "hantu"/driver rusak), dan
 * kamera default yang dipilih browser bisa gagal walau izin sudah diberikan.
 * Karena itu, bila percobaan default gagal, kita coba tiap kamera satu per satu.
 */
async function acquireCameraStream(mode: 'user' | 'environment'): Promise<MediaStream> {
  const attempts: MediaStreamConstraints[] = [
    // "ideal" = preferensi, bukan paksaan -> tidak memicu OverconstrainedError di desktop
    { video: { facingMode: { ideal: mode } }, audio: false },
    { video: true, audio: false },
  ];

  let lastError: unknown = null;

  for (const constraints of attempts) {
    try {
      return await navigator.mediaDevices.getUserMedia(constraints);
    } catch (err) {
      lastError = err;
      const name = (err as DOMException)?.name;
      // Jangan lanjut mencoba bila user benar-benar menolak izin
      if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || name === 'SecurityError') {
        throw err;
      }
    }
  }

  // Percobaan terakhir: pilih deviceId kamera satu per satu secara eksplisit
  let cameras: MediaDeviceInfo[] = [];
  try {
    const devices = await navigator.mediaDevices.enumerateDevices();
    cameras = devices.filter((d) => d.kind === 'videoinput' && d.deviceId);
    console.info(
      '[Camera] Perangkat video terdeteksi:',
      cameras.map((d) => `${d.label || '(tanpa nama)'} [${d.deviceId.slice(0, 8)}]`)
    );
  } catch (err) {
    lastError = err;
  }

  // Dua putaran: kamera kadang masih "sibuk" sesaat setelah dilepas proses lain.
  for (let round = 0; round < 2; round += 1) {
    for (const cam of cameras) {
      try {
        return await navigator.mediaDevices.getUserMedia({
          video: { deviceId: { exact: cam.deviceId } },
          audio: false,
        });
      } catch (err) {
        lastError = err;
      }
    }
    if (round === 0) {
      await new Promise((resolve) => setTimeout(resolve, 400));
    }
  }

  throw lastError ?? new DOMException('Kamera tidak tersedia', 'NotFoundError');
}

export const CameraScreen: React.FC<CameraScreenProps> = ({
  currentEvent,
  guestName,
  setGuestName,
  photosRemaining,
  onUploadPhoto,
  onClose,
}) => {
  const videoRef = useRef<HTMLVideoElement>(null);
  const fileInputRef = useRef<HTMLInputElement>(null);
  const streamRef = useRef<MediaStream | null>(null);
  const requestIdRef = useRef<number>(0);

  const [cameraStatus, setCameraStatus] = useState<CameraStatus>('idle');
  const [cameraError, setCameraError] = useState<string>('');
  const [cameraErrorDetail, setCameraErrorDetail] = useState<string>('');
  const [isReady, setIsReady] = useState<boolean>(false);
  const [consent, setConsent] = useState<boolean>(false);
  const [facingMode, setFacingMode] = useState<'user' | 'environment'>('environment');
  const [flashMode, setFlashMode] = useState<'off' | 'on' | 'auto'>('auto');
  const [selectedFilter, setSelectedFilter] = useState<PhotoFilter>('kodak90s');
  const [selectedFrame, setSelectedFrame] = useState<FrameStyle>(currentEvent.defaultFrameStyle || 'polaroid');

  const [isFlashing, setIsFlashing] = useState<boolean>(false);
  const [isProcessing, setIsProcessing] = useState<boolean>(false);
  const [isUploading, setIsUploading] = useState<boolean>(false);
  const [uploadError, setUploadError] = useState<string>('');
  const [uploadSuccess, setUploadSuccess] = useState<boolean>(false);

  // Captured snapshot state for confirmation modal
  const [capturedRawUrl, setCapturedRawUrl] = useState<string | null>(null);
  const [framedPreviewUrl, setFramedPreviewUrl] = useState<string | null>(null);
  const [captionInput, setCaptionInput] = useState<string>('');
  const [tempGuestName, setTempGuestName] = useState<string>(guestName || '');

  // Cleanup saat unmount / pindah halaman
  useEffect(() => {
    return () => {
      requestIdRef.current += 1;
      const stream = streamRef.current;
      streamRef.current = null;
      if (stream) {
        stream.getTracks().forEach((track) => track.stop());
      }
    };
  }, []);

  // getUserMedia hanya dipanggil dari aksi pengguna (tombol), bukan otomatis
  const startCamera = async (mode: 'user' | 'environment' = facingMode) => {
    if (!window.isSecureContext) {
      setCameraStatus('error');
      setCameraError(
        'Kamera hanya bisa diakses lewat localhost atau HTTPS. Buka aplikasi di http://localhost:5173 (bukan lewat IP/LAN biasa).'
      );
      setCameraErrorDetail('Bukan secure context (butuh localhost/HTTPS)');
      return;
    }

    if (!navigator.mediaDevices?.getUserMedia) {
      setCameraStatus('error');
      setCameraError(
        'Browser ini tidak mendukung akses kamera. Gunakan Chrome/Edge terbaru, atau unggah foto dari galeri.'
      );
      setCameraErrorDetail('navigator.mediaDevices.getUserMedia tidak tersedia');
      return;
    }

    const requestId = ++requestIdRef.current;

    // Hentikan stream lama sebelum memulai yang baru (aman untuk StrictMode)
    const existing = streamRef.current;
    streamRef.current = null;
    if (existing) {
      existing.getTracks().forEach((track) => track.stop());
    }
    if (videoRef.current) {
      videoRef.current.srcObject = null;
    }
    setIsReady(false);
    setCameraStatus('requesting');
    setCameraError('');
    setCameraErrorDetail('');

    try {
      const stream = await acquireCameraStream(mode);

      // Abaikan hasil async yang sudah basi (mis. StrictMode double-run / user menutup layar)
      if (requestId !== requestIdRef.current) {
        stream.getTracks().forEach((track) => track.stop());
        return;
      }

      const video = videoRef.current;
      if (!video) {
        stream.getTracks().forEach((track) => track.stop());
        return;
      }

      streamRef.current = stream;
      video.srcObject = stream;

      try {
        await video.play();
      } catch {
        // Atribut autoPlay + muted tetap menjadi fallback
      }

      if (requestId !== requestIdRef.current) {
        stream.getTracks().forEach((track) => track.stop());
        return;
      }

      setCameraStatus('active');
    } catch (err) {
      if (requestId !== requestIdRef.current) return;
      console.error('Gagal membuka kamera:', err);
      const domErr = err as DOMException;
      setCameraStatus('error');
      setCameraError(getCameraErrorMessage(err));
      setCameraErrorDetail(
        `${domErr?.name || 'Error'}${domErr?.message ? `: ${domErr.message}` : ''}`
      );
      setIsReady(false);
    }
  };

  // Flash toggle cycle
  const toggleFlash = () => {
    if (flashMode === 'auto') {
      setFlashMode('on');
      cameraSound.playFlashWhine();
    } else if (flashMode === 'on') {
      setFlashMode('off');
    } else {
      setFlashMode('auto');
    }
  };

  // Flip camera: hentikan stream lama, mulai ulang dengan mode baru
  const flipCamera = () => {
    if (cameraStatus !== 'active') return;
    const next = facingMode === 'environment' ? 'user' : 'environment';
    setFacingMode(next);
    void startCamera(next);
  };

  // Ambil frame dari <video> lewat canvas -> Blob JPEG
  const captureFrame = (): Promise<Blob | null> =>
    new Promise((resolve) => {
      const video = videoRef.current;
      if (!video || video.videoWidth === 0 || video.readyState < 2) {
        resolve(null);
        return;
      }

      const canvas = document.createElement('canvas');
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;

      const ctx = canvas.getContext('2d');
      if (!ctx) {
        resolve(null);
        return;
      }

      if (facingMode === 'user') {
        // Mirror selfie camera
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
      }

      ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
      canvas.toBlob((blob) => resolve(blob), 'image/jpeg', 0.85);
    });

  // Capture Photo
  const handleShutter = async () => {
    if (photosRemaining <= 0 && currentEvent.maxPhotosPerGuest > 0) {
      alert('Kuota foto kamu untuk acara ini sudah habis! Hubungi penyelenggara bila butuh tambahan.');
      return;
    }

    if (cameraStatus !== 'active' || !isReady) {
      setCameraError('Kamera belum siap. Tunggu sebentar, lalu tekan tombol jepret lagi.');
      return;
    }

    setIsProcessing(true);
    setCameraError('');

    // Audio & Flash effect
    const shouldFlash = flashMode === 'on' || (flashMode === 'auto' && Math.random() > 0.4);
    if (shouldFlash) {
      setIsFlashing(true);
      setTimeout(() => setIsFlashing(false), 400);
    }

    cameraSound.playShutterSound();

    try {
      const blob = await captureFrame();
      if (!blob) {
        throw new Error('Gagal mengambil gambar dari kamera. Pastikan kamera sudah aktif, lalu coba lagi.');
      }

      const rawUrl = URL.createObjectURL(blob);
      setCapturedRawUrl(rawUrl);

      // Render framed preview dari frame kamera
      const rendered = await renderFramedPhoto({
        imageSrc: rawUrl,
        frameStyle: selectedFrame,
        filter: selectedFilter,
        guestName: tempGuestName || guestName || 'Tamu Istimewa',
        caption: captionInput,
        eventTitle: currentEvent.hosts || currentEvent.title,
        hashtag: currentEvent.hashtag,
      });
      setFramedPreviewUrl(rendered);

      // Advance film winding sound
      setTimeout(() => {
        cameraSound.playFilmAdvance();
      }, 450);
    } catch (err) {
      console.error(err);
      setCameraError(err instanceof Error ? err.message : 'Gagal memproses foto.');
    } finally {
      setIsProcessing(false);
    }
  };

  // Handle file upload fallback
  const handleFileUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = async (event) => {
      const raw = event.target?.result as string;
      setCapturedRawUrl(raw);
      setUploadError('');
      cameraSound.playShutterSound();
      cameraSound.playFilmAdvance();

      try {
        const rendered = await renderFramedPhoto({
          imageSrc: raw,
          frameStyle: selectedFrame,
          filter: selectedFilter,
          guestName: tempGuestName || guestName || 'Tamu Istimewa',
          caption: captionInput,
          eventTitle: currentEvent.hosts || currentEvent.title,
          hashtag: currentEvent.hashtag,
        });
        setFramedPreviewUrl(rendered);
      } catch (err) {
        console.error(err);
        setCameraError('Gagal memproses foto dari galeri. Coba pilih file lain.');
      }
    };
    reader.readAsDataURL(file);
  };

  // Re-render framed preview when user edits caption or frame in the modal
  const updateFramedPreview = async (
    newFrame: FrameStyle,
    newFilter: PhotoFilter,
    newCaption: string,
    newName: string
  ) => {
    if (!capturedRawUrl) return;
    try {
      const rendered = await renderFramedPhoto({
        imageSrc: capturedRawUrl,
        frameStyle: newFrame,
        filter: newFilter,
        guestName: newName || 'Tamu Istimewa',
        caption: newCaption,
        eventTitle: currentEvent.hosts || currentEvent.title,
        hashtag: currentEvent.hashtag,
      });
      setFramedPreviewUrl(rendered);
    } catch (e) {
      console.error(e);
    }
  };

  const clearCapture = () => {
    setFramedPreviewUrl(null);
    if (capturedRawUrl?.startsWith('blob:')) {
      URL.revokeObjectURL(capturedRawUrl);
    }
    setCapturedRawUrl(null);
    setCaptionInput('');
    setUploadError('');
    setUploadSuccess(false);
  };

  // Finalize and upload photo (multipart + consent) to Laravel
  const handleConfirmPhoto = async () => {
    if (!framedPreviewUrl || isUploading) return;

    if (!consent) {
      setUploadError('Persetujuan penggunaan kamera diperlukan sebelum mengirim foto.');
      return;
    }

    setIsUploading(true);
    setUploadError('');

    const finalGuestName = tempGuestName.trim() || guestName || 'Tamu Tanpa Nama';
    setGuestName(finalGuestName);

    try {
      const imageBlob = dataUrlToBlob(framedPreviewUrl);
      await onUploadPhoto({
        imageBlob,
        guestName: finalGuestName,
        caption: captionInput.trim(),
        filter: selectedFilter,
        frameStyle: selectedFrame,
        consent: true,
      });

      // Audio & celebratory confetti
      cameraSound.playSuccessChime();
      confetti({
        particleCount: 80,
        spread: 70,
        origin: { y: 0.6 },
        colors: ['#D4AF37', '#8F3E22', '#24211E', '#FFFFFF'],
      });

      setUploadSuccess(true);
      window.setTimeout(() => {
        clearCapture();
      }, 2400);
    } catch (err) {
      setUploadError(err instanceof Error ? err.message : 'Foto gagal dikirim. Silakan coba lagi.');
    } finally {
      setIsUploading(false);
    }
  };

  const filters: { id: PhotoFilter; label: string; tone: string }[] = [
    { id: 'kodak90s', label: 'Kodak 90s', tone: 'bg-amber-100 text-amber-900 border-amber-300' },
    { id: 'fuji_clean', label: 'Fuji Clean', tone: 'bg-emerald-50 text-emerald-900 border-emerald-300' },
    { id: 'bw_noir', label: 'Ilford B&W', tone: 'bg-neutral-800 text-neutral-100 border-neutral-600' },
    { id: 'golden_hour', label: 'Golden Hour', tone: 'bg-orange-100 text-orange-900 border-orange-300' },
    { id: 'vintage_warm', label: 'Warm 70s', tone: 'bg-stone-200 text-stone-900 border-stone-400' },
    { id: 'normal', label: 'Natural', tone: 'bg-white text-gray-800 border-gray-300' },
  ];

  const frameOptions: { id: FrameStyle; label: string }[] = [
    { id: 'polaroid', label: 'Polaroid' },
    { id: 'film35mm', label: '35mm Film' },
    { id: 'gold_luxury', label: 'Gold Foil' },
    { id: 'editorial', label: 'Editorial' },
    { id: 'kraft', label: 'Kraft Card' },
  ];

  const shutterDisabled =
    isProcessing || !isReady || cameraStatus !== 'active' || (photosRemaining <= 0 && currentEvent.maxPhotosPerGuest > 0);

  return (
    <div className="min-h-[calc(100svh-4rem)] bg-[#191716] flex flex-col justify-between items-center p-3 sm:p-6 select-none relative overflow-hidden">
      {/* Visual Flash Burst Overlay */}
      {isFlashing && (
        <div className="absolute inset-0 bg-white z-50 animate-flash pointer-events-none" />
      )}

      {/* Top Controls Bar */}
      <div className="w-full max-w-md flex items-center justify-between text-white/90 z-10 px-2 py-1">
        <button
          onClick={onClose}
          className="p-2 rounded-full bg-white/10 hover:bg-white/20 backdrop-blur-md transition-colors cursor-pointer"
          title="Tutup Kamera"
        >
          <X className="w-5 h-5 text-white" />
        </button>

        {/* Remaining Photos Counter Badge */}
        <div className="flex items-center gap-2 px-3 py-1.5 rounded-full bg-black/60 border border-white/15 backdrop-blur-md">
          <Film className="w-3.5 h-3.5 text-amber-400" />
          <span className="font-mono-retro text-xs font-bold tracking-wider text-amber-300">
            {currentEvent.maxPhotosPerGuest > 0 ? `${photosRemaining} FOTO TERSISA` : 'UNLIMITED'}
          </span>
        </div>

        {/* Flash Mode Toggle */}
        <button
          onClick={toggleFlash}
          className="p-2 rounded-full bg-white/10 hover:bg-white/20 backdrop-blur-md transition-colors flex items-center gap-1 cursor-pointer"
          title="Atur Flash"
        >
          {flashMode === 'off' ? (
            <ZapOff className="w-5 h-5 text-white/60" />
          ) : (
            <Zap className={`w-5 h-5 ${flashMode === 'on' ? 'text-amber-400 fill-amber-400' : 'text-white'}`} />
          )}
          <span className="text-[10px] font-bold uppercase tracking-wider">{flashMode}</span>
        </button>
      </div>

      {/* Retro Disposable Camera Body / Viewfinder */}
      <div className="w-full max-w-md flex-1 flex flex-col justify-center items-center my-2 relative">
        <div className="w-full aspect-[4/5] max-h-[58svh] rounded-3xl bg-[#282523] border-4 border-[#3D3834] shadow-2xl overflow-hidden relative flex items-center justify-center">
          {/* Live Video Stream */}
          <video
            ref={videoRef}
            autoPlay
            playsInline
            muted
            onLoadedMetadata={(e) => setIsReady(e.currentTarget.videoWidth > 0)}
            onCanPlay={() => setIsReady(true)}
            className={`w-full h-full object-cover ${facingMode === 'user' ? 'scale-x-[-1]' : ''} ${
              selectedFilter === 'bw_noir'
                ? 'grayscale contrast-125'
                : selectedFilter === 'golden_hour'
                ? 'sepia-[0.3] hue-rotate-[-10deg] brightness-105'
                : selectedFilter === 'kodak90s'
                ? 'contrast-115 saturate-125 sepia-[0.2]'
                : ''
            }`}
          />

          {/* Camera Consent / Status Overlay */}
          {cameraStatus !== 'active' && (
            <div className="absolute inset-0 z-20 bg-black/80 backdrop-blur-sm flex flex-col items-center justify-center gap-3 p-6 text-center text-white">
              {cameraStatus === 'requesting' ? (
                <>
                  <Loader2 className="w-7 h-7 animate-spin text-amber-300" />
                  <p className="text-sm font-semibold">Membuka kamera...</p>
                  <p className="text-[11px] text-white/60">Izinkan akses kamera bila browser meminta.</p>
                </>
              ) : cameraStatus === 'error' ? (
                <>
                  <AlertCircle className="w-8 h-8 text-rose-400" />
                  <p className="text-sm font-semibold">Kamera tidak dapat dibuka</p>
                  <p className="text-[11px] leading-relaxed text-white/70 max-w-[260px]">{cameraError}</p>
                  {cameraErrorDetail && (
                    <p className="text-[10px] font-mono break-all text-white/40 max-w-[260px]">
                      Kode: {cameraErrorDetail}
                    </p>
                  )}
                  <button
                    onClick={() => void startCamera()}
                    className="mt-1 px-4 py-2 rounded-full bg-[#8F3E22] hover:bg-[#78341B] text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer"
                  >
                    <RefreshCw className="w-3.5 h-3.5" />
                    Coba Lagi
                  </button>
                  {currentEvent.allowGalleryUpload && (
                    <button
                      onClick={() => fileInputRef.current?.click()}
                      className="text-[11px] text-white/70 underline cursor-pointer"
                    >
                      atau unggah foto dari galeri
                    </button>
                  )}
                </>
              ) : (
                <>
                  <div className="w-12 h-12 rounded-full bg-white/10 flex items-center justify-center">
                    <ShieldCheck className="w-6 h-6 text-emerald-300" />
                  </div>
                  <p className="text-sm font-semibold">Sebelum mengaktifkan kamera</p>
                  <p className="text-[11px] leading-relaxed text-white/70 max-w-[260px]">
                    Kamera hanya aktif setelah Anda menyetujui. Foto yang diambil akan diunggah ke galeri acara.
                  </p>
                  <label className="flex items-start gap-2 text-left text-[11px] text-white/80 max-w-[260px] cursor-pointer">
                    <input
                      type="checkbox"
                      checked={consent}
                      onChange={(e) => setConsent(e.target.checked)}
                      className="mt-0.5 accent-[#8F3E22]"
                    />
                    <span>Saya setuju kamera diaktifkan dan foto diunggah ke galeri acara ini.</span>
                  </label>
                  <button
                    onClick={() => void startCamera()}
                    disabled={!consent}
                    className="mt-1 px-5 py-2 rounded-full bg-[#8F3E22] hover:bg-[#78341B] text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    <Camera className="w-3.5 h-3.5" />
                    Aktifkan Kamera
                  </button>
                  {currentEvent.allowGalleryUpload && (
                    <button
                      onClick={() => fileInputRef.current?.click()}
                      className="text-[11px] text-white/70 underline cursor-pointer"
                    >
                      atau unggah foto dari galeri
                    </button>
                  )}
                </>
              )}
            </div>
          )}

          {/* "Kamera aktif" indicator */}
          {cameraStatus === 'active' && isReady && (
            <div className="absolute top-3 left-3 z-20 flex items-center gap-1.5 rounded-full bg-black/60 px-2.5 py-1 text-[10px] font-semibold text-emerald-300">
              <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" />
              Kamera aktif
            </div>
          )}

          {/* Viewfinder Target Overlay */}
          <div className="absolute inset-0 pointer-events-none p-6 flex flex-col justify-between">
            <div className="flex justify-between items-start">
              <div className="w-6 h-6 border-t-2 border-l-2 border-white/60 rounded-tl-lg" />
              <div className="text-[10px] font-mono-retro tracking-widest text-white/70 bg-black/40 px-2 py-0.5 rounded">
                EXP {11 - photosRemaining}/10
              </div>
              <div className="w-6 h-6 border-t-2 border-r-2 border-white/60 rounded-tr-lg" />
            </div>

            <div className="self-center flex flex-col items-center gap-1">
              <div className="w-8 h-8 rounded-full border border-white/40 flex items-center justify-center">
                <div className="w-1.5 h-1.5 rounded-full bg-white/70" />
              </div>
            </div>

            <div className="flex justify-between items-end">
              <div className="w-6 h-6 border-b-2 border-l-2 border-white/60 rounded-bl-lg" />
              <div className="text-[11px] font-serif text-white/80 bg-black/40 px-2.5 py-0.5 rounded backdrop-blur-sm">
                {currentEvent.hashtag}
              </div>
              <div className="w-6 h-6 border-b-2 border-r-2 border-white/60 rounded-br-lg" />
            </div>
          </div>

          {/* Camera Flip Button (Inside Viewfinder) */}
          {cameraStatus === 'active' && isReady && (
            <button
              onClick={flipCamera}
              className="absolute bottom-4 right-4 p-2.5 rounded-full bg-black/60 hover:bg-black/80 text-white backdrop-blur-md transition-transform active:scale-95 cursor-pointer z-10"
              title="Ganti Kamera Depan/Belakang"
            >
              <RefreshCw className="w-4 h-4" />
            </button>
          )}
        </div>

        {/* Capture error banner while camera is active */}
        {cameraError && cameraStatus === 'active' && (
          <p className="mt-2 max-w-md text-center text-[11px] text-rose-300">{cameraError}</p>
        )}
      </div>

      {/* Filter Selection Strip */}
      <div className="w-full max-w-md py-1 overflow-x-auto no-scrollbar flex items-center gap-2 px-1">
        {filters.map((f) => (
          <button
            key={f.id}
            onClick={() => setSelectedFilter(f.id)}
            className={`px-3 py-1 rounded-full text-xs font-medium whitespace-nowrap border transition-all cursor-pointer ${
              selectedFilter === f.id
                ? 'scale-105 shadow-md ring-2 ring-amber-400 font-bold ' + f.tone
                : 'bg-white/10 text-white/70 border-white/10 hover:bg-white/20'
            }`}
          >
            {f.label}
          </button>
        ))}
      </div>

      {/* Bottom Shutter Controls */}
      <div className="w-full max-w-md bg-[#24211E]/90 border border-white/10 backdrop-blur-lg rounded-2xl p-4 flex items-center justify-between gap-4 mt-2">
        {/* Upload from Gallery fallback */}
        {currentEvent.allowGalleryUpload ? (
          <div>
            <button
              onClick={() => fileInputRef.current?.click()}
              className="p-3 rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors cursor-pointer flex flex-col items-center"
              title="Unggah dari Galeri HP"
            >
              <ImageIcon className="w-5 h-5 text-white/80" />
            </button>
            <input
              ref={fileInputRef}
              type="file"
              accept="image/*"
              onChange={handleFileUpload}
              className="hidden"
            />
          </div>
        ) : (
          <div className="w-11" />
        )}

        {/* Big Shutter Button */}
        <div className="flex-1 flex justify-center">
          <button
            disabled={shutterDisabled}
            onClick={handleShutter}
            className={`w-20 h-20 rounded-full border-4 border-[#EAE2D5] bg-gradient-to-tr from-[#94381C] to-[#E3542C] shadow-lg active:scale-90 transition-all flex items-center justify-center ${
              isProcessing ? 'opacity-50 animate-pulse' : shutterDisabled ? 'opacity-40 cursor-not-allowed' : 'hover:scale-105 cursor-pointer'
            }`}
            title={cameraStatus === 'active' ? 'Ambil Foto' : 'Aktifkan kamera dulu'}
          >
            <div className="w-14 h-14 rounded-full border-2 border-white/40 bg-white/20 flex items-center justify-center">
              <Camera className="w-7 h-7 text-white" />
            </div>
          </button>
        </div>

        {/* Frame Style Quick Switcher */}
        <div className="flex flex-col items-end">
          <label className="text-[10px] text-white/50 uppercase font-bold tracking-wider mb-1">Bingkai</label>
          <select
            value={selectedFrame}
            onChange={(e) => setSelectedFrame(e.target.value as FrameStyle)}
            className="bg-white/10 border border-white/20 text-white text-xs rounded-lg px-2 py-1.5 outline-none cursor-pointer"
          >
            {frameOptions.map((opt) => (
              <option key={opt.id} value={opt.id} className="bg-[#24211E] text-white">
                {opt.label}
              </option>
            ))}
          </select>
        </div>
      </div>

      {/* Captured Photo Preview & Sign Modal */}
      {framedPreviewUrl && (
        <div className="fixed inset-0 z-50 bg-black/85 backdrop-blur-md flex flex-col items-center justify-center p-4 overflow-y-auto">
          <div className="w-full max-w-sm bg-[#FAF7F2] rounded-3xl p-5 shadow-2xl border border-[#E8DFD3] flex flex-col items-center text-[#24211E] animate-in fade-in zoom-in-95 duration-200">
            <div className="w-full flex items-center justify-between pb-2 mb-2 border-b border-[#E8DFD3]">
              <span className="font-serif font-bold text-base">
                {uploadSuccess ? 'Foto Terkirim' : 'Hasil Jepretan Candid'}
              </span>
              <button
                onClick={clearCapture}
                disabled={isUploading}
                className="p-1.5 rounded-full hover:bg-black/5 text-gray-500 cursor-pointer disabled:opacity-40"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {uploadSuccess ? (
              <div className="py-12 flex flex-col items-center gap-3 text-center">
                <div className="w-14 h-14 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                  <CheckCircle2 className="w-8 h-8" />
                </div>
                <p className="text-sm font-semibold text-[#24211E]">Foto berhasil dikirim ke galeri acara!</p>
                <p className="text-[11px] text-[#7C6C58]">Terima kasih sudah mengabadikan momen ini.</p>
              </div>
            ) : (
              <>
                {/* Framed Photo Output Preview */}
                <div className="w-full max-h-[46svh] flex justify-center items-center my-2 overflow-hidden rounded-xl bg-black/5 p-1">
                  <img
                    src={framedPreviewUrl}
                    alt="Framed Preview"
                    className="max-h-[44svh] object-contain rounded-lg shadow-polaroid"
                  />
                </div>

                {/* Inputs: Guest Name & Caption/Wishes */}
                <div className="w-full space-y-2.5 mt-2">
                  <div>
                    <label className="block text-[11px] font-bold text-[#6B5E4F] uppercase tracking-wide mb-1">
                      Nama Kamu (Tamu):
                    </label>
                    <input
                      type="text"
                      placeholder="Contoh: Budi & Sarah"
                      value={tempGuestName}
                      onChange={(e) => {
                        setTempGuestName(e.target.value);
                        updateFramedPreview(selectedFrame, selectedFilter, captionInput, e.target.value);
                      }}
                      className="w-full px-3 py-2 text-xs rounded-xl border border-[#DCD1C2] bg-white focus:outline-none focus:ring-2 focus:ring-[#8F3E22]"
                    />
                  </div>

                  <div>
                    <label className="block text-[11px] font-bold text-[#6B5E4F] uppercase tracking-wide mb-1">
                      Pesan / Ucapan Singkat (opsional):
                    </label>
                    <input
                      type="text"
                      placeholder="Selamat berbahagia Sarah & Dimas! 🎉"
                      value={captionInput}
                      maxLength={75}
                      onChange={(e) => {
                        setCaptionInput(e.target.value);
                        updateFramedPreview(selectedFrame, selectedFilter, e.target.value, tempGuestName);
                      }}
                      className="w-full px-3 py-2 text-xs rounded-xl border border-[#DCD1C2] bg-white focus:outline-none focus:ring-2 focus:ring-[#8F3E22]"
                    />
                  </div>

                  {uploadError && (
                    <div className="flex items-start gap-1.5 rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-[11px] text-rose-700">
                      <AlertCircle className="w-3.5 h-3.5 mt-0.5 shrink-0" />
                      <span>{uploadError}</span>
                    </div>
                  )}

                  {/* Confirm / Send Button */}
                  <button
                    onClick={handleConfirmPhoto}
                    disabled={isUploading}
                    className="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-[#8F3E22] to-[#B34D29] hover:from-[#7C361D] hover:to-[#9E4323] text-white font-semibold text-sm shadow-md flex items-center justify-center gap-2 cursor-pointer mt-3 transition-transform active:scale-98 disabled:opacity-60 disabled:cursor-not-allowed"
                  >
                    {isUploading ? (
                      <>
                        <Loader2 className="w-4 h-4 animate-spin" />
                        Mengirim foto...
                      </>
                    ) : uploadError ? (
                      <>
                        <RefreshCw className="w-4 h-4" />
                        Coba Lagi
                      </>
                    ) : (
                      <>
                        <Send className="w-4 h-4" />
                        Kirim & Tayangkan ke Galeri Acara
                      </>
                    )}
                  </button>
                </div>
              </>
            )}
          </div>
        </div>
      )}
    </div>
  );
};
