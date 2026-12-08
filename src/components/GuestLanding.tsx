import React, { useState } from 'react';
import {
  Camera,
  Heart,
  Upload,
  User,
  Tv,
  LogOut,
  ArrowRight,
  Loader2,
  Database
} from 'lucide-react';
import type { CandidEvent, CandidPhoto, UserAccount } from '../types';

interface GuestLandingProps {
  currentEvent: CandidEvent;
  photos: CandidPhoto[];
  currentUser: UserAccount | null;
  isAuthLoading: boolean;
  guestName: string;
  photosRemaining: number;
  onEnterName: (name: string) => Promise<void>;
  onUpdateName: (name: string) => Promise<void>;
  onLogout: () => void;
  onOpenCamera: () => void;
  onOpenLiveDisplay: () => void;
  onToggleLike: (photoId: string) => void;
  onSelectPhoto: (photo: CandidPhoto) => void;
  onFileUpload: (e: React.ChangeEvent<HTMLInputElement>) => void;
}

export const GuestLanding: React.FC<GuestLandingProps> = ({
  currentEvent,
  photos,
  currentUser,
  isAuthLoading,
  guestName,
  photosRemaining,
  onEnterName,
  onUpdateName,
  onLogout,
  onOpenCamera,
  onOpenLiveDisplay,
  onToggleLike,
  onSelectPhoto,
  onFileUpload,
}) => {
  const [activeTab, setActiveTab] = useState<'all' | 'mine' | 'popular'>('all');
  const [nameInput, setNameInput] = useState<string>('');
  const [isSubmittingName, setIsSubmittingName] = useState<boolean>(false);
  const [nameError, setNameError] = useState<string>('');

  const [isEditingName, setIsEditingName] = useState<boolean>(false);
  const [tempName, setTempName] = useState<string>(guestName);

  const fileInputRef = React.useRef<HTMLInputElement>(null);

  const handleGateSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    const trimmed = nameInput.trim();
    if (!trimmed) {
      setNameError('Silakan masukkan nama kamu terlebih dahulu.');
      return;
    }
    setNameError('');
    setIsSubmittingName(true);
    try {
      await onEnterName(trimmed);
      setNameInput('');
    } catch (err) {
      setNameError(err instanceof Error ? err.message : 'Gagal menyimpan akun user. Pastikan server Laravel aktif.');
    } finally {
      setIsSubmittingName(false);
    }
  };

  const handleSaveName = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!tempName.trim()) return;
    setIsSubmittingName(true);
    try {
      await onUpdateName(tempName.trim());
      setIsEditingName(false);
    } catch (err) {
      alert(err instanceof Error ? err.message : 'Gagal memperbarui nama.');
    } finally {
      setIsSubmittingName(false);
    }
  };

  // =========================================================================
  // GATE VIEW: Sebelum masuk ke menu utama, hanya tampilkan desain + input nama
  // =========================================================================
  if (!currentUser) {
    return (
      <div className="w-full max-w-md mx-auto min-h-[100svh] px-4 py-4 flex flex-col items-center justify-center relative overflow-hidden select-none bg-[#F5EAD8]">
        {/* Pressed Daisy Sticker in Top-Right Corner */}
        <div className="absolute top-2 right-2 w-16 h-16 pointer-events-none z-20 transform rotate-6">
          <img
            src="/daisy_sticker.png"
            alt="Daisy"
            className="w-full h-full object-contain filter drop-shadow-sm opacity-95"
            onError={(e) => {
              (e.target as HTMLElement).style.display = 'none';
            }}
          />
        </div>

        {/* Welcome Design Section */}
        <section className="w-full flex flex-col items-center justify-center">
          {/* Top Powered-by Pill Badge */}
          <div className="mb-1.5 inline-flex items-center justify-center">
            <div className="border border-[#D4C3AC] bg-[#F5EAD8]/80 backdrop-blur-xs rounded-full px-4 py-1 text-[11px] font-mono tracking-wider text-[#635543] shadow-2xs">
              Powered by Invistory.com
            </div>
          </div>

          {/* Main Title: Candid Cam with Hand-drawn Heart */}
          <div className="text-center my-0.5">
            <h1 className="font-calligraphy text-[42px] sm:text-[46px] text-[#28211A] flex items-center justify-center gap-1.5 leading-tight tracking-wide">
              Candid Cam
              <span className="text-[#DE7771] text-2xl filter drop-shadow-xs transform rotate-6 inline-block">
                ♥
              </span>
            </h1>
          </div>

          {/* Centerpiece Framed Photo */}
          <div className="w-full max-w-[300px] mt-1.5 relative">
            <div className="w-full bg-[#1A1816] rounded-3xl p-2 shadow-2xl border border-black/50 relative">
              <div
                className="relative rounded-2xl overflow-hidden w-full bg-[#221F1D]"
                style={{ aspectRatio: '9/16', maxHeight: '44svh' }}
              >
                <img
                  src={currentEvent.coverImage || '/dimas_devi_clean.jpg'}
                  alt={currentEvent.hosts}
                  className="w-full h-full object-cover"
                  onError={(e) => {
                    (e.target as HTMLImageElement).src = '/hero_couple.png';
                  }}
                />
                <div className="absolute inset-0 bg-radial from-transparent via-black/10 to-black/35 pointer-events-none" />
              </div>
            </div>

            {/* Decorative Sparkle */}
            <div className="absolute -bottom-3 -right-3 text-[#A89885] text-xl select-none pointer-events-none font-serif">
              ✳
            </div>
          </div>

          {/* Couple Calligraphy Heading */}
          <div className="text-center mt-3.5 space-y-0.5 relative z-10">
            <h2 className="font-calligraphy text-[30px] sm:text-[34px] text-[#2B231C] font-normal leading-tight tracking-wide text-balance">
              {currentEvent.title} {currentEvent.hosts}
            </h2>
            <p className="text-xs text-[#8C7A65] font-medium tracking-wide">
              {currentEvent.participantCount ?? 0} peserta bergabung
            </p>
          </div>

          {/* Name Input Form (Gate to Menu Utama) */}
          <div className="w-full max-w-[340px] mt-4 bg-white/80 backdrop-blur-sm border border-[#DFD0BC] rounded-2xl p-4 shadow-sm">
            {isAuthLoading ? (
              <div className="flex items-center justify-center gap-2 py-3 text-xs text-[#635543]">
                <Loader2 className="w-4 h-4 animate-spin text-[#8F3E22]" />
                <span>Memuat sesi akun...</span>
              </div>
            ) : (
              <form onSubmit={handleGateSubmit} className="space-y-2.5">
                <label
                  htmlFor="guest-name-gate"
                  className="block text-center text-xs font-semibold text-[#4F4132]"
                >
                  Masukkan nama kamu untuk masuk ke acara
                </label>
                <input
                  id="guest-name-gate"
                  type="text"
                  placeholder="Nama lengkap atau panggilan..."
                  value={nameInput}
                  onChange={(e) => setNameInput(e.target.value)}
                  maxLength={80}
                  autoFocus
                  className="w-full px-3.5 py-2.5 text-sm rounded-xl border border-[#D5C6B3] bg-white text-[#28211A] placeholder:text-[#A69581] outline-none focus:ring-2 focus:ring-[#8F3E22]"
                />
                {nameError && (
                  <p className="text-[11px] text-red-600 text-center font-medium">{nameError}</p>
                )}
                <button
                  type="submit"
                  disabled={isSubmittingName}
                  className="w-full py-2.5 px-4 rounded-xl bg-[#8F3E22] hover:bg-[#78331B] text-white font-semibold text-xs sm:text-sm shadow-md flex items-center justify-center gap-2 transition-all active:scale-98 cursor-pointer disabled:opacity-60"
                >
                  {isSubmittingName ? (
                    <>
                      <Loader2 className="w-4 h-4 animate-spin" />
                      <span>Menyimpan Akun...</span>
                    </>
                  ) : (
                    <>
                      <span>Masuk ke Menu Utama</span>
                      <ArrowRight className="w-4 h-4" />
                    </>
                  )}
                </button>
              </form>
            )}
          </div>
        </section>
      </div>
    );
  }

  // =========================================================================
  // MENU UTAMA: Tampil setelah user menginput nama dan tersimpan di database
  // =========================================================================
  const filteredPhotos = photos.filter((p) => {
    if (activeTab === 'mine') {
      return guestName && p.guestName.toLowerCase() === guestName.toLowerCase();
    }
    return true;
  });

  if (activeTab === 'popular') {
    filteredPhotos.sort((a, b) => b.likes - a.likes);
  }

  return (
    <div className="w-full max-w-md mx-auto min-h-screen px-4 pt-3 pb-16 flex flex-col items-center relative overflow-hidden select-none bg-[#F5EAD8]">
      {/* Pressed Daisy Sticker in Top-Right Corner */}
      <div className="absolute top-1 right-2 w-16 h-16 pointer-events-none z-20 transform rotate-6">
        <img
          src="/daisy_sticker.png"
          alt="Daisy"
          className="w-full h-full object-contain filter drop-shadow-sm opacity-95"
          onError={(e) => {
            (e.target as HTMLElement).style.display = 'none';
          }}
        />
      </div>

      {/* Compact Event Header in Main Menu */}
      <div className="w-full text-center pt-3 pb-2">
        <div className="inline-flex items-center border border-[#D4C3AC] bg-[#F5EAD8]/80 rounded-full px-3.5 py-0.5 text-[10px] font-mono tracking-wider text-[#635543]">
          {currentEvent.hashtag || 'Candid Cam'}
        </div>
        <h1 className="font-calligraphy text-[38px] text-[#28211A] flex items-center justify-center gap-1.5 leading-tight mt-1">
          Candid Cam
          <span className="text-[#DE7771] text-xl">♥</span>
        </h1>
        <p className="font-calligraphy text-2xl text-[#4F4132] -mt-1">
          {currentEvent.title} {currentEvent.hosts}
        </p>
        <p className="text-[11px] text-[#8C7A65] mt-0.5">
          {currentEvent.date} • {currentEvent.participantCount ?? 0} peserta bergabung
        </p>
      </div>

      {/* Guest Account & Remaining Quota Box */}
      <div className="w-full mt-4 bg-white/80 backdrop-blur-sm border border-[#E3D6C5] rounded-2xl p-4 shadow-xs">
        <div className="flex items-center justify-between gap-2">
          <div className="flex items-center gap-2.5 min-w-0">
            <div className="w-9 h-9 rounded-full bg-[#EAE0D3] text-[#5C4D3B] flex items-center justify-center shrink-0">
              <User className="w-4 h-4" />
            </div>
            {isEditingName ? (
              <form onSubmit={handleSaveName} className="flex items-center gap-1.5">
                <input
                  type="text"
                  placeholder="Nama kamu..."
                  value={tempName}
                  onChange={(e) => setTempName(e.target.value)}
                  className="px-2.5 py-1 text-xs rounded-lg border border-[#D5C6B3] bg-white outline-none w-36 focus:ring-1 focus:ring-[#8F3E22]"
                />
                <button
                  type="submit"
                  disabled={isSubmittingName}
                  className="px-2.5 py-1 rounded-lg bg-[#8F3E22] text-white text-xs font-semibold cursor-pointer disabled:opacity-50"
                >
                  OK
                </button>
                <button
                  type="button"
                  onClick={() => setIsEditingName(false)}
                  className="px-2 py-1 text-[11px] text-[#786754] cursor-pointer"
                >
                  Batal
                </button>
              </form>
            ) : (
              <div className="min-w-0">
                <div className="flex items-center gap-1.5">
                  <span className="text-xs font-semibold text-[#28211A] truncate">{guestName}</span>
                  <button
                    onClick={() => {
                      setTempName(guestName);
                      setIsEditingName(true);
                    }}
                    className="text-[10px] text-[#8F3E22] underline cursor-pointer shrink-0"
                  >
                    Ubah
                  </button>
                </div>
                <p className="text-[11px] text-[#786754]">
                  {currentEvent.maxPhotosPerGuest > 0
                    ? `${photosRemaining} foto tersisa`
                    : 'Foto sepuasnya'}
                </p>
              </div>
            )}
          </div>

          <div className="flex items-center gap-1.5 shrink-0">
            <span className="text-[10px] uppercase font-bold tracking-widest px-2 py-0.5 rounded-full bg-[#EAE0D3] text-[#61503C]">
              {currentUser.role === 'admin' ? 'Host' : 'Tamu'}
            </span>
            <button
              onClick={onLogout}
              title="Keluar / Ganti Akun"
              className="p-1.5 rounded-full text-[#786754] hover:bg-[#EAE0D3] hover:text-[#28211A] transition-colors cursor-pointer"
            >
              <LogOut className="w-3.5 h-3.5" />
            </button>
          </div>
        </div>
      </div>

      {/* Primary Action Buttons */}
      <div className="w-full space-y-2.5 mt-4">
        <button
          onClick={onOpenCamera}
          className="w-full py-3.5 px-6 rounded-full bg-[#8F3E22] hover:bg-[#78331B] text-white font-semibold text-sm shadow-md flex items-center justify-center gap-2 transition-transform active:scale-98 cursor-pointer tracking-wide"
        >
          <Camera className="w-4 h-4" />
          Buka Disposable Cam
        </button>

        <div className="grid grid-cols-2 gap-2.5">
          {currentEvent.allowGalleryUpload && (
            <div>
              <button
                onClick={() => fileInputRef.current?.click()}
                className="w-full py-2.5 px-3 rounded-full bg-white/80 hover:bg-white border border-[#D8C7B2] text-[#4F4132] text-xs font-medium flex items-center justify-center gap-1.5 transition-colors cursor-pointer shadow-2xs"
              >
                <Upload className="w-3.5 h-3.5" />
                Upload Galeri
              </button>
              <input
                ref={fileInputRef}
                type="file"
                accept="image/*"
                onChange={onFileUpload}
                className="hidden"
              />
            </div>
          )}

          <button
            onClick={onOpenLiveDisplay}
            className="w-full py-2.5 px-3 rounded-full bg-white/80 hover:bg-white border border-[#D8C7B2] text-[#4F4132] text-xs font-medium flex items-center justify-center gap-1.5 transition-colors cursor-pointer shadow-2xs"
          >
            <Tv className="w-3.5 h-3.5" />
            Layar Proyektor
          </button>
        </div>

        <a
          href="/dashboard"
          target="_blank"
          rel="noopener noreferrer"
          className="w-full py-2 px-3 rounded-full bg-[#24211E]/90 hover:bg-[#24211E] text-[#F5EAD8] text-xs font-medium flex items-center justify-center gap-1.5 transition-colors shadow-2xs"
        >
          <Database className="w-3.5 h-3.5" />
          Buka Dashboard Database Laravel
        </a>
      </div>

      {/* Event Photo Feed & Gallery Section */}
      <div className="w-full mt-8 space-y-4">
        <div className="flex items-center justify-between border-b border-[#E3D6C5] pb-2">
          <div>
            <h3 className="font-calligraphy text-2xl text-[#2B231C]">Galeri Candid</h3>
            <p className="text-[11px] text-[#7C6C58]">Foto jepretan tamu acara malam ini</p>
          </div>

          {/* Filter Tabs */}
          <div className="flex items-center gap-1 bg-[#E8DCcb] p-0.5 rounded-full text-[11px]">
            <button
              onClick={() => setActiveTab('all')}
              className={`px-3 py-1 rounded-full transition-all cursor-pointer ${
                activeTab === 'all'
                  ? 'bg-white text-[#24211E] shadow-2xs font-semibold'
                  : 'text-[#6B5A46]'
              }`}
            >
              Semua
            </button>
            <button
              onClick={() => setActiveTab('popular')}
              className={`px-3 py-1 rounded-full transition-all cursor-pointer ${
                activeTab === 'popular'
                  ? 'bg-white text-[#24211E] shadow-2xs font-semibold'
                  : 'text-[#6B5A46]'
              }`}
            >
              Populer
            </button>
            <button
              onClick={() => setActiveTab('mine')}
              className={`px-3 py-1 rounded-full transition-all cursor-pointer ${
                activeTab === 'mine'
                  ? 'bg-white text-[#24211E] shadow-2xs font-semibold'
                  : 'text-[#6B5A46]'
              }`}
            >
              Milik Saya
            </button>
          </div>
        </div>

        {/* Polaroid Photos Masonry Feed */}
        {filteredPhotos.length === 0 ? (
          <div className="bg-white/60 rounded-2xl p-8 text-center border border-[#E3D6C5] space-y-2">
            <Camera className="w-8 h-8 text-[#8F3E22] mx-auto opacity-70" />
            <p className="text-xs text-[#7C6C58]">
              {activeTab === 'mine'
                ? 'Belum ada foto yang kamu ambil. Buka kamera dan jepret momen candid pertamamu!'
                : 'Belum ada foto. Jadilah yang pertama mengabadikan momen!'}
            </p>
          </div>
        ) : (
          <div className="grid grid-cols-2 gap-3.5">
            {filteredPhotos.map((photo, idx) => (
              <div
                key={photo.id}
                onClick={() => onSelectPhoto(photo)}
                className="bg-white rounded-xl p-2.5 shadow-sm border border-[#E3D6C5] flex flex-col justify-between cursor-pointer transform hover:scale-[1.02] transition-transform"
                style={{
                  transform: `rotate(${((idx % 4) - 1.5) * 1.5}deg)`,
                }}
              >
                <div className="w-full aspect-[3/4] rounded-lg overflow-hidden bg-black/5">
                  <img
                    src={photo.photoUrl}
                    alt={photo.caption || 'Candid'}
                    className="w-full h-full object-cover"
                    loading="lazy"
                  />
                </div>

                <div className="pt-2 px-0.5">
                  {photo.caption && (
                    <p className="font-handwriting text-xs text-[#2B231C] line-clamp-1">
                      "{photo.caption}"
                    </p>
                  )}
                  <div className="flex items-center justify-between pt-1 mt-1 border-t border-[#F0E8DC] text-[10px]">
                    <span className="font-medium text-[#7C6C58] truncate max-w-[80px]">
                      {photo.guestName}
                    </span>
                    <button
                      onClick={(e) => {
                        e.stopPropagation();
                        onToggleLike(photo.id);
                      }}
                      className="flex items-center gap-1 text-[#7C6C58] cursor-pointer"
                    >
                      <Heart
                        className={`w-3 h-3 ${
                          photo.likedByMe ? 'fill-rose-500 text-rose-500' : ''
                        }`}
                      />
                      <span>{photo.likes}</span>
                    </button>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};
