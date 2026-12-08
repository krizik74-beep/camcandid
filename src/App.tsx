import React, { useState, useEffect, useCallback } from 'react';
import type { CandidEvent, CandidPhoto, PhotoUploadPayload, UserAccount } from './types';
import {
  fetchEvents,
  fetchPhotos,
  fetchCurrentUser,
  enterGuestAccount,
  logoutGuestAccount,
  savePhotoToServer,
  uploadPhotoToServer,
  togglePhotoLikeOnServer,
  deletePhotoOnServer,
  DEFAULT_EVENT
} from './utils/storage';
import { renderFramedPhoto } from './utils/canvas';
import { cameraSound } from './utils/audio';

import { GuestLanding } from './components/GuestLanding';
import { CameraScreen } from './components/CameraScreen';
import { HostDashboard } from './components/HostDashboard';
import { PhotoDetailModal } from './components/PhotoDetailModal';
import { PrintableTentCard } from './components/PrintableTentCard';
import { ShareModal } from './components/ShareModal';

import { Settings, Share2, ArrowLeft, Printer } from 'lucide-react';
import confetti from 'canvas-confetti';
import './App.css';

export function App() {
  const [events, setEvents] = useState<CandidEvent[]>([DEFAULT_EVENT]);
  const [currentEvent, setCurrentEvent] = useState<CandidEvent>(DEFAULT_EVENT);
  const [photos, setPhotos] = useState<CandidPhoto[]>([]);
  const [currentTab, setCurrentTab] = useState<'guest' | 'camera' | 'admin'>('guest');

  // Authenticated Guest / User Account State (null = belum input nama)
  const [currentUser, setCurrentUser] = useState<UserAccount | null>(null);
  const [isAuthLoading, setIsAuthLoading] = useState<boolean>(true);
  const [guestName, setGuestName] = useState<string>('');
  const [photosRemaining, setPhotosRemaining] = useState<number>(10);

  // Modals
  const [selectedPhoto, setSelectedPhoto] = useState<CandidPhoto | null>(null);
  const [showPrintCard, setShowPrintCard] = useState<boolean>(false);
  const [showShare, setShowShare] = useState<boolean>(false);

  // Link dummy untuk dibagikan ke tamu (belum di-hosting)
  const shareLink = `https://candidcam.id/e/${currentEvent.id}`;

  // Initialize events & check existing user session from database
  useEffect(() => {
    let mounted = true;

    async function init() {
      const [loadedEvents, user] = await Promise.all([fetchEvents(), fetchCurrentUser()]);
      if (!mounted) return;

      setEvents(loadedEvents);

      const urlParams = new URLSearchParams(window.location.search);
      const candidId = urlParams.get('candidId');
      const matchedEvent = candidId ? loadedEvents.find((e) => e.id === candidId) : null;
      const activeEvent = matchedEvent || loadedEvents[0] || DEFAULT_EVENT;
      setCurrentEvent(activeEvent);

      if (user) {
        setCurrentUser(user);
        setGuestName(user.name);
        setPhotosRemaining(user.photosRemaining);
      } else {
        setPhotosRemaining(activeEvent.maxPhotosPerGuest);
      }

      setIsAuthLoading(false);
    }

    init();
    return () => {
      mounted = false;
    };
  }, []);

  // Load photos from database whenever currentEvent or currentUser changes
  const eventId = currentEvent.id;
  const userId = currentUser?.id;

  const refreshPhotos = useCallback(async () => {
    if (!eventId) return;
    const eventPhotos = await fetchPhotos(eventId);
    setPhotos(eventPhotos);
  }, [eventId]);

  useEffect(() => {
    let active = true;
    if (!eventId) return;
    fetchPhotos(eventId).then((eventPhotos) => {
      if (active) {
        setPhotos(eventPhotos);
      }
    });
    return () => {
      active = false;
    };
  }, [eventId, userId]);

  // Sync updates across tabs/components
  useEffect(() => {
    const handleStorageUpdate = () => {
      refreshPhotos();
      fetchEvents().then(setEvents);
    };

    window.addEventListener('candidsnap_storage_updated', handleStorageUpdate);
    return () => window.removeEventListener('candidsnap_storage_updated', handleStorageUpdate);
  }, [refreshPhotos]);

  // Handler: Guest enters name on welcome gate -> create/login user in DB
  const handleEnterName = async (name: string) => {
    const { user, participantCount } = await enterGuestAccount(name, currentEvent.id);
    setCurrentUser(user);
    setGuestName(user.name);
    setPhotosRemaining(user.photosRemaining);
    setCurrentEvent((prev) => ({ ...prev, participantCount }));
  };

  // Handler: Guest updates name inside main menu
  const handleUpdateName = async (name: string) => {
    const { user } = await enterGuestAccount(name, currentEvent.id, currentUser?.sessionToken);
    setCurrentUser(user);
    setGuestName(user.name);
  };

  // Handler: Guest logs out -> back to design + name input gate
  const handleLogout = () => {
    logoutGuestAccount();
    setCurrentUser(null);
    setGuestName('');
    setPhotosRemaining(currentEvent.maxPhotosPerGuest);
    setCurrentTab('guest');
  };

  // Handler: Photo Saved to Laravel Database
  const handlePhotoSaved = async (newPhoto: CandidPhoto) => {
    const result = await savePhotoToServer({
      id: newPhoto.id,
      eventId: newPhoto.eventId,
      guestName: newPhoto.guestName,
      photoUrl: newPhoto.photoUrl,
      caption: newPhoto.caption,
      filter: newPhoto.filter,
      frameStyle: newPhoto.frameStyle,
    });

    setPhotos((prev) => [result.photo, ...prev]);
    setPhotosRemaining(result.photosRemaining);
    if (result.user) {
      setCurrentUser(result.user);
    }
  };

  // Handler: Upload foto kamera (multipart + consent) ke Laravel
  const handleUploadPhoto = async (payload: PhotoUploadPayload) => {
    const result = await uploadPhotoToServer({ ...payload, eventId: currentEvent.id });
    setPhotos((prev) => [result.photo, ...prev]);
    setPhotosRemaining(result.photosRemaining);
    if (result.user) {
      setCurrentUser(result.user);
    }
  };

  // Handler: Like Photo
  const handleToggleLike = async (photoId: string) => {
    try {
      const result = await togglePhotoLikeOnServer(photoId);
      setPhotos((prev) =>
        prev.map((p) =>
          p.id === photoId ? { ...p, likes: result.likes, likedByMe: result.likedByMe } : p
        )
      );
      if (selectedPhoto && selectedPhoto.id === photoId) {
        setSelectedPhoto((prev) =>
          prev ? { ...prev, likes: result.likes, likedByMe: result.likedByMe } : null
        );
      }
    } catch (err) {
      console.error('Failed to toggle like', err);
    }
  };

  // Handler: Delete Photo
  const handleDeletePhoto = async (photoId: string) => {
    try {
      await deletePhotoOnServer(photoId);
      setPhotos((prev) => prev.filter((p) => p.id !== photoId));
    } catch (err) {
      alert(err instanceof Error ? err.message : 'Gagal menghapus foto.');
    }
  };

  // Handler: File Upload from Guest Landing
  const handleFileUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    if (photosRemaining <= 0 && currentEvent.maxPhotosPerGuest > 0) {
      alert('Kuota foto kamu untuk acara ini sudah habis!');
      return;
    }

    const reader = new FileReader();
    reader.onload = async (event) => {
      const raw = event.target?.result as string;
      cameraSound.playShutterSound();

      try {
        const framed = await renderFramedPhoto({
          imageSrc: raw,
          frameStyle: currentEvent.defaultFrameStyle || 'polaroid',
          filter: 'kodak90s',
          guestName: guestName || 'Tamu Istimewa',
          caption: 'Candid moments!',
          eventTitle: currentEvent.hosts || currentEvent.title,
          hashtag: currentEvent.hashtag,
        });

        const newPhoto: CandidPhoto = {
          id: `candid-${Date.now()}-${Math.random().toString(36).substr(2, 6)}`,
          eventId: currentEvent.id,
          guestName: guestName || 'Tamu Istimewa',
          photoUrl: framed,
          caption: 'Candid moments!',
          filter: 'kodak90s',
          frameStyle: currentEvent.defaultFrameStyle || 'polaroid',
          likes: 1,
          likedByMe: true,
          createdAt: new Date().toISOString(),
        };

        await handlePhotoSaved(newPhoto);

        cameraSound.playSuccessChime();
        confetti({
          particleCount: 70,
          spread: 60,
          origin: { y: 0.6 },
          colors: ['#D4AF37', '#8F3E22', '#24211E'],
        });
      } catch (err) {
        console.error('Failed to process image upload', err);
        alert(err instanceof Error ? err.message : 'Gagal mengunggah foto.');
      }
    };
    reader.readAsDataURL(file);
  };

  return (
    <div className="min-h-screen bg-[#F5EAD8] text-[#28211A] flex flex-col justify-between selection:bg-[#E2D1BD]">
      {/* If in admin mode, show a clean header with a back button */}
      {currentTab === 'admin' && (
        <header className="sticky top-0 z-40 bg-[#FAF7F2]/95 backdrop-blur-md border-b border-[#E8DFD3] px-4 py-3 flex items-center justify-between">
          <button
            onClick={() => setCurrentTab('guest')}
            className="flex items-center gap-2 text-xs font-semibold text-[#8F3E22] hover:underline cursor-pointer"
          >
            <ArrowLeft className="w-4 h-4" />
            Kembali ke Tampilan Tamu
          </button>
          <span className="text-xs font-mono font-medium text-[#7C6C58]">Panel Penyelenggara</span>
        </header>
      )}

      {/* Main Content Area */}
      <main className="flex-1">
        {currentTab === 'guest' && (
          <GuestLanding
            currentEvent={currentEvent}
            photos={photos}
            currentUser={currentUser}
            isAuthLoading={isAuthLoading}
            guestName={guestName}
            photosRemaining={photosRemaining}
            onEnterName={handleEnterName}
            onUpdateName={handleUpdateName}
            onLogout={handleLogout}
            onOpenCamera={() => setCurrentTab('camera')}
            onOpenShare={() => setShowShare(true)}
            onToggleLike={handleToggleLike}
            onSelectPhoto={(photo) => setSelectedPhoto(photo)}
            onFileUpload={handleFileUpload}
          />
        )}

        {currentTab === 'camera' && (
          <CameraScreen
            currentEvent={currentEvent}
            guestName={guestName}
            setGuestName={setGuestName}
            photosRemaining={photosRemaining}
            onUploadPhoto={handleUploadPhoto}
            onClose={() => setCurrentTab('guest')}
          />
        )}

        {currentTab === 'admin' && (
          <HostDashboard
            currentEvent={currentEvent}
            events={events}
            onSelectEvent={(ev) => setCurrentEvent(ev)}
            onUpdateEvent={(updated) => {
              setCurrentEvent(updated);
              setEvents((prev) => prev.map((ev) => (ev.id === updated.id ? updated : ev)));
            }}
            onCreateNewEvent={(newEv) => {
              setEvents((prev) => [newEv, ...prev]);
              setCurrentEvent(newEv);
            }}
            photos={photos}
            onOpenPrintCard={() => setShowPrintCard(true)}
            onViewPhoto={(photo) => setSelectedPhoto(photo)}
          />
        )}
      </main>

      {/* Bottom Controls: hanya muncul di Menu Utama setelah user input nama */}
      {currentTab === 'guest' && currentUser !== null && (
        <div className="w-full max-w-md mx-auto py-6 text-center text-xs text-[#8C7A65] bg-[#F5EAD8]">
          <div className="flex flex-wrap items-center justify-center gap-3 text-[11px] mb-2 px-4">
            <button
              onClick={() => setShowShare(true)}
              className="flex items-center gap-1 hover:text-[#28211A] transition-colors cursor-pointer"
            >
              <Share2 className="w-3.5 h-3.5" />
              Bagikan
            </button>
            <span>•</span>
            <button
              onClick={() => setShowPrintCard(true)}
              className="flex items-center gap-1 hover:text-[#28211A] transition-colors cursor-pointer"
            >
              <Printer className="w-3.5 h-3.5" />
              Kartu Meja QR
            </button>
            <span>•</span>
            <button
              onClick={() => setCurrentTab('admin')}
              className="flex items-center gap-1 hover:text-[#28211A] transition-colors cursor-pointer"
            >
              <Settings className="w-3.5 h-3.5" />
              Pengaturan
            </button>
          </div>
          <p className="text-[10px] text-[#A69581]">
            Candid Cam • Diabadikan bersama oleh para tamu pesta
          </p>
        </div>
      )}

      {/* Photo Detail Modal */}
      {selectedPhoto && (
        <PhotoDetailModal
          photo={selectedPhoto}
          onClose={() => setSelectedPhoto(null)}
          onToggleLike={handleToggleLike}
          onDelete={handleDeletePhoto}
          isAdmin={currentTab === 'admin'}
        />
      )}

      {/* Printable Tent Card Modal */}
      {showPrintCard && (
        <PrintableTentCard
          currentEvent={currentEvent}
          onClose={() => setShowPrintCard(false)}
        />
      )}

      {/* Share Modal */}
      {showShare && (
        <ShareModal
          link={shareLink}
          eventTitle={currentEvent.hosts || currentEvent.title}
          onClose={() => setShowShare(false)}
        />
      )}
    </div>
  );
}

export default App;
