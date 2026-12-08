import type { CandidEvent, CandidPhoto, GuestSession, PhotoUploadPayload, UserAccount } from '../types';
import QRCode from 'qrcode';
import JSZip from 'jszip';

const STORAGE_KEY_SESSION_TOKEN = 'candidsnap_session_token';
const STORAGE_KEY_USER = 'candidsnap_user';
const STORAGE_KEY_GUEST_PREFIX = 'candidsnap_guest_';

// Base URL API. Kosong = pakai proxy Vite / origin yang sama.
const API_BASE = (import.meta.env.VITE_API_URL ?? '').replace(/\/+$/, '');

// Initial realistic fallback event
export const DEFAULT_EVENT: CandidEvent = {
  id: '01a0bbd0-8124-701f-9aa2-e7d3eca1df95',
  title: 'The Wedding of',
  hosts: 'Dimas & Devi',
  date: '28 November 2026',
  venue: 'Plataran Hutan Kota, Senayan, Jakarta',
  description: 'Abadikan tawa, haru, dan setiap momen spontan kita malam ini. Semua foto langsung tayang di layar proyektor!',
  hashtag: '#DimasDeviStory',
  maxPhotosPerGuest: 10,
  allowGalleryUpload: true,
  defaultFrameStyle: 'polaroid',
  frameCaption: 'Dimas & Devi • 28.11.2026',
  coverImage: '/dimas_devi_clean.jpg',
  participantCount: 5,
};

function getSessionToken(): string | null {
  try {
    return localStorage.getItem(STORAGE_KEY_SESSION_TOKEN);
  } catch {
    return null;
  }
}

function setSessionUser(user: UserAccount | null) {
  try {
    if (user) {
      localStorage.setItem(STORAGE_KEY_SESSION_TOKEN, user.sessionToken);
      localStorage.setItem(STORAGE_KEY_USER, JSON.stringify(user));
    } else {
      localStorage.removeItem(STORAGE_KEY_SESSION_TOKEN);
      localStorage.removeItem(STORAGE_KEY_USER);
    }
  } catch {
    // ignore storage errors
  }
}

export function getCachedUser(): UserAccount | null {
  try {
    const raw = localStorage.getItem(STORAGE_KEY_USER);
    if (!raw) return null;
    return JSON.parse(raw) as UserAccount;
  } catch {
    return null;
  }
}

async function apiRequest<T>(url: string, options: RequestInit = {}): Promise<T> {
  const token = getSessionToken();
  const headers = new Headers(options.headers || {});
  if (!headers.has('Content-Type') && !(options.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json');
  }
  headers.set('Accept', 'application/json');
  if (token) {
    headers.set('X-Guest-Token', token);
  }

  const response = await fetch(`${API_BASE}${url}`, { ...options, headers });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new Error(data.message || `Request failed (${response.status})`);
  }
  return data as T;
}

/**
 * Upload multipart. Content-Type sengaja tidak di-set manual agar browser
 * menulis sendiri boundary FormData.
 */
async function apiUpload<T>(url: string, formData: FormData): Promise<T> {
  const token = getSessionToken();
  const headers = new Headers({ Accept: 'application/json' });
  if (token) {
    headers.set('X-Guest-Token', token);
  }

  const response = await fetch(`${API_BASE}${url}`, {
    method: 'POST',
    body: formData,
    headers,
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const errors = data.errors as Record<string, string[]> | undefined;
    const firstError = errors ? Object.values(errors)[0]?.[0] : undefined;
    throw new Error(data.message || firstError || `Upload gagal (${response.status})`);
  }
  return data as T;
}

export function dataUrlToBlob(dataUrl: string): Blob {
  const [header, base64] = dataUrl.split(',');
  const mime = /data:([^;]+)/.exec(header)?.[1] || 'image/jpeg';
  const binary = atob(base64 || '');
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i += 1) {
    bytes[i] = binary.charCodeAt(i);
  }
  return new Blob([bytes], { type: mime });
}

// Guest Auth / Account Entry
export async function enterGuestAccount(
  name: string,
  eventId?: string,
  existingToken?: string | null
): Promise<{ user: UserAccount; participantCount: number }> {
  const result = await apiRequest<{ user: UserAccount; participantCount: number }>('/api/users/enter', {
    method: 'POST',
    body: JSON.stringify({
      name: name.trim(),
      eventId,
      sessionToken: existingToken || undefined,
    }),
  });
  setSessionUser(result.user);
  return result;
}

export async function fetchCurrentUser(): Promise<UserAccount | null> {
  const token = getSessionToken();
  if (!token) return null;
  try {
    const result = await apiRequest<{ user: UserAccount | null }>('/api/users/me');
    if (result.user) {
      setSessionUser(result.user);
      return result.user;
    }
    setSessionUser(null);
    return null;
  } catch {
    return getCachedUser();
  }
}

export function logoutGuestAccount() {
  setSessionUser(null);
}

// Events API
export async function fetchEvents(): Promise<CandidEvent[]> {
  try {
    const result = await apiRequest<{ events: CandidEvent[] }>('/api/events');
    return result.events.length > 0 ? result.events : [DEFAULT_EVENT];
  } catch (err) {
    console.error('Failed to fetch events from API', err);
    return [DEFAULT_EVENT];
  }
}

export async function createEventOnServer(event: Partial<CandidEvent>): Promise<CandidEvent> {
  const result = await apiRequest<{ event: CandidEvent }>('/api/events', {
    method: 'POST',
    body: JSON.stringify(event),
  });
  return result.event;
}

export async function saveEventOnServer(event: CandidEvent): Promise<CandidEvent> {
  const result = await apiRequest<{ event: CandidEvent }>(`/api/events/${event.id}`, {
    method: 'PUT',
    body: JSON.stringify(event),
  });
  return result.event;
}

// Photos API
export async function fetchPhotos(eventId?: string): Promise<CandidPhoto[]> {
  try {
    const query = eventId ? `?eventId=${encodeURIComponent(eventId)}` : '';
    const result = await apiRequest<{ photos: CandidPhoto[] }>(`/api/photos${query}`);
    return result.photos;
  } catch (err) {
    console.error('Failed to fetch photos from API', err);
    return [];
  }
}

export async function savePhotoToServer(photo: {
  id?: string;
  eventId: string;
  guestName: string;
  photoUrl: string;
  caption?: string;
  filter: string;
  frameStyle: string;
}): Promise<{ photo: CandidPhoto; photosRemaining: number; user: UserAccount }> {
  const result = await apiRequest<{ photo: CandidPhoto; photosRemaining: number; user: UserAccount }>(
    '/api/photos',
    {
      method: 'POST',
      body: JSON.stringify({
        ...photo,
        sessionToken: getSessionToken(),
      }),
    }
  );
  if (result.user) {
    setSessionUser(result.user);
  }
  window.dispatchEvent(new CustomEvent('candidsnap_new_photo', { detail: result.photo }));
  window.dispatchEvent(new Event('candidsnap_storage_updated'));
  return result;
}

// Upload kamera: multipart ke /api/upload-photo (field "photo" + "consent")
export async function uploadPhotoToServer(
  payload: PhotoUploadPayload & { eventId: string }
): Promise<{ photo: CandidPhoto; photosRemaining: number; user: UserAccount }> {
  const formData = new FormData();
  formData.append('photo', payload.imageBlob, `candid-${Date.now()}.jpg`);
  formData.append('consent', payload.consent ? '1' : '0');
  formData.append('eventId', payload.eventId);
  formData.append('guestName', payload.guestName);
  formData.append('caption', payload.caption ?? '');
  formData.append('filter', payload.filter);
  formData.append('frameStyle', payload.frameStyle);

  const token = getSessionToken();
  if (token) {
    formData.append('sessionToken', token);
  }

  const result = await apiUpload<{ photo: CandidPhoto; photosRemaining: number; user: UserAccount }>(
    '/api/upload-photo',
    formData
  );

  if (result.user) {
    setSessionUser(result.user);
  }
  window.dispatchEvent(new CustomEvent('candidsnap_new_photo', { detail: result.photo }));
  window.dispatchEvent(new Event('candidsnap_storage_updated'));
  return result;
}

export async function togglePhotoLikeOnServer(
  photoId: string
): Promise<{ likes: number; likedByMe: boolean }> {
  return apiRequest<{ likes: number; likedByMe: boolean }>(`/api/photos/${photoId}/like`, {
    method: 'POST',
    body: JSON.stringify({ sessionToken: getSessionToken() }),
  });
}

export async function deletePhotoOnServer(photoId: string): Promise<void> {
  await apiRequest<{ deleted: boolean }>(`/api/photos/${photoId}`, {
    method: 'DELETE',
  });
  window.dispatchEvent(new Event('candidsnap_storage_updated'));
}

// Legacy local guest session helper (fallback compatibility)
export function getGuestSession(eventId: string, defaultQuota = 10): GuestSession {
  const key = `${STORAGE_KEY_GUEST_PREFIX}${eventId}`;
  try {
    const raw = localStorage.getItem(key);
    if (raw) {
      return JSON.parse(raw) as GuestSession;
    }
  } catch {
    // ignore
  }
  return { guestName: '', photosRemaining: defaultQuota, takenPhotoIds: [] };
}

// QR Code Generator
export async function generateEventQRCode(eventId: string): Promise<string> {
  const url = `${window.location.origin}${window.location.pathname}?candidId=${eventId}`;
  try {
    return await QRCode.toDataURL(url, {
      width: 480,
      margin: 2,
      color: {
        dark: '#24211E',
        light: '#FFFFFF',
      },
      errorCorrectionLevel: 'H',
    });
  } catch (err) {
    console.error('Failed to generate QR code', err);
    return '';
  }
}

// Bulk ZIP Downloader for Host
export async function downloadAllPhotosAsZip(eventId: string, eventTitle: string, photosList?: CandidPhoto[]) {
  const photos = photosList ?? (await fetchPhotos(eventId));
  if (photos.length === 0) {
    alert('Belum ada foto yang diambil tamu untuk acara ini.');
    return;
  }

  const zip = new JSZip();
  const folder = zip.folder(`candid-photos-${eventId.substring(0, 8)}`);

  for (let i = 0; i < photos.length; i++) {
    const p = photos[i];
    try {
      if (p.photoUrl.startsWith('data:image')) {
        const base64Data = p.photoUrl.split(',')[1];
        const filename = `${i + 1}_${p.guestName.replace(/[^a-zA-Z0-9]/g, '_')}_${p.id}.jpg`;
        folder?.file(filename, base64Data, { base64: true });
      } else {
        const resp = await fetch(p.photoUrl);
        const blob = await resp.blob();
        const filename = `${i + 1}_${p.guestName.replace(/[^a-zA-Z0-9]/g, '_')}_${p.id}.jpg`;
        folder?.file(filename, blob);
      }
    } catch (e) {
      console.warn('Skipped archiving photo', p.id, e);
    }
  }

  const content = await zip.generateAsync({ type: 'blob' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(content);
  a.download = `CandidSnap-${eventTitle.replace(/[^a-zA-Z0-9]/g, '_')}.zip`;
  a.click();
}
