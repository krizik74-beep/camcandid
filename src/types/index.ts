export type FrameStyle = 'polaroid' | 'film35mm' | 'editorial' | 'gold_luxury' | 'kraft';

export type PhotoFilter = 'normal' | 'kodak90s' | 'fuji_clean' | 'bw_noir' | 'golden_hour' | 'vintage_warm';

export interface UserAccount {
  id: number;
  name: string;
  username: string;
  role: 'guest' | 'host' | 'admin';
  eventId: string | null;
  photosRemaining: number;
  sessionToken: string;
  lastActiveAt?: string;
  createdAt?: string;
}

export interface PhotoUploadPayload {
  imageBlob: Blob;
  guestName: string;
  caption?: string;
  filter: PhotoFilter;
  frameStyle: FrameStyle;
  consent: boolean;
}

export interface CandidPhoto {
  id: string;
  eventId: string;
  userId?: number | null;
  guestName: string;
  photoUrl: string; // Server storage URL or Base64/external URL
  caption?: string;
  filter: PhotoFilter;
  frameStyle: FrameStyle;
  likes: number;
  likedByMe?: boolean;
  createdAt: string; // ISO string
}

export interface CandidEvent {
  id: string;
  title: string;
  hosts: string; // e.g. "Dimas & Devi"
  date: string; // e.g. "28 November 2026"
  venue: string; // e.g. "Plataran Hutan Kota, Jakarta"
  description: string;
  hashtag: string;
  maxPhotosPerGuest: number; // e.g. 10 or 0 for unlimited
  allowGalleryUpload: boolean;
  defaultFrameStyle: FrameStyle;
  frameCaption: string; // e.g. "Dimas & Devi • 28.11.2026"
  passcode?: string;
  coverImage?: string;
  participantCount?: number;
}

export interface GuestSession {
  guestName: string;
  photosRemaining: number;
  takenPhotoIds: string[];
}
