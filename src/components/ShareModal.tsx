import React, { useEffect, useState } from 'react';
import { X, Copy, Check, Share2 } from 'lucide-react';
import QRCode from 'qrcode';

interface ShareModalProps {
  link: string;
  eventTitle: string;
  onClose: () => void;
}

export const ShareModal: React.FC<ShareModalProps> = ({ link, eventTitle, onClose }) => {
  const [qrDataUrl, setQrDataUrl] = useState<string>('');
  const [copied, setCopied] = useState<boolean>(false);

  useEffect(() => {
    let active = true;

    QRCode.toDataURL(link, {
      width: 480,
      margin: 2,
      color: {
        dark: '#24211E',
        light: '#FFFFFF',
      },
      errorCorrectionLevel: 'H',
    })
      .then((url) => {
        if (active) setQrDataUrl(url);
      })
      .catch((err) => console.error('Failed to generate QR code', err));

    return () => {
      active = false;
    };
  }, [link]);

  const handleCopy = async () => {
    try {
      await navigator.clipboard.writeText(link);
    } catch {
      // Fallback untuk browser tanpa izin clipboard (mis. non-HTTPS)
      const textarea = document.createElement('textarea');
      textarea.value = link;
      textarea.style.position = 'fixed';
      textarea.style.opacity = '0';
      document.body.appendChild(textarea);
      textarea.select();
      document.execCommand('copy');
      document.body.removeChild(textarea);
    }
    setCopied(true);
    window.setTimeout(() => setCopied(false), 2000);
  };

  return (
    <div className="fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4 overflow-y-auto">
      <div className="bg-[#FAF7F2] rounded-3xl max-w-md w-full p-6 shadow-2xl border border-[#E8DFD3] flex flex-col items-center">
        {/* Header */}
        <div className="w-full flex items-center justify-between pb-4 border-b border-[#E8DFD3]">
          <div className="flex items-center gap-2">
            <div className="w-8 h-8 rounded-full bg-[#F0E8DC] text-[#8F3E22] flex items-center justify-center">
              <Share2 className="w-4 h-4" />
            </div>
            <div>
              <h3 className="font-serif font-bold text-lg text-[#24211E]">Bagikan Acara</h3>
              <p className="text-[11px] text-[#8C7D6B] truncate max-w-[220px]">{eventTitle}</p>
            </div>
          </div>
          <button
            onClick={onClose}
            className="p-2 rounded-full hover:bg-black/5 text-gray-500 cursor-pointer"
            aria-label="Tutup"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* QR Code */}
        <div className="mt-5 p-3 bg-white rounded-2xl border border-[#E8DFD3] shadow-sm">
          {qrDataUrl ? (
            <img src={qrDataUrl} alt="QR code link acara" className="w-52 h-52" />
          ) : (
            <div className="w-52 h-52 flex items-center justify-center text-[11px] text-[#A69581]">
              Membuat QR code...
            </div>
          )}
        </div>

        <p className="mt-4 text-xs text-[#615241] text-center">
          Pindai QR code ini atau bagikan link acara ke para tamu.
        </p>

        {/* Link + Copy */}
        <div className="w-full mt-4 flex items-stretch gap-2">
          <input
            readOnly
            value={link}
            onFocus={(e) => e.currentTarget.select()}
            className="flex-1 min-w-0 px-3 py-2.5 text-xs text-[#4F4132] bg-white border border-[#D8C7B2] rounded-xl outline-none"
          />
          <button
            onClick={handleCopy}
            className="shrink-0 flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#8F3E22] hover:bg-[#78341C] text-white text-xs font-semibold shadow cursor-pointer transition-transform active:scale-95"
          >
            {copied ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
            {copied ? 'Tersalin' : 'Salin'}
          </button>
        </div>

        <p className="mt-3 text-[10px] text-[#A69581] text-center">
          Link masih dummy (belum di-hosting) — akan diganti dengan URL asli nanti.
        </p>
      </div>
    </div>
  );
};
