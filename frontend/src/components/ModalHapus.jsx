import React from 'react';
import { AlertTriangle, X } from 'lucide-react';

/**
 * Komponen Pop-up Konfirmasi Hapus / Aksi Sensitif (K-01)
 */
export default function ModalHapus({
  open,
  title = 'Konfirmasi Penghapusan',
  message = 'Apakah Anda yakin ingin menghapus data ini?',
  confirmText = 'Ya, Hapus',
  confirmVariant = 'danger',
  loading = false,
  onConfirm,
  onClose,
}) {
  if (!open) return null;

  return (
    <div className="modal-overlay" onClick={onClose}>
      <div className="modal-box" onClick={(e) => e.stopPropagation()} style={{ maxWidth: 440 }}>
        <div className="modal-header">
          <h3 style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <AlertTriangle size={18} color={confirmVariant === 'danger' ? '#dc2626' : '#d97706'} />
            {title}
          </h3>
          <button
            className="btn btn-xs btn-secondary"
            onClick={onClose}
            disabled={loading}
            aria-label="Tutup"
          >
            <X size={15} />
          </button>
        </div>
        <div className="modal-body">
          <p style={{ color: '#475569', lineHeight: 1.6 }}>{message}</p>
        </div>
        <div className="modal-footer">
          <button className="btn btn-secondary" onClick={onClose} disabled={loading}>
            Batal
          </button>
          <button
            className={`btn ${confirmVariant === 'danger' ? 'btn-danger' : 'btn-primary'}`}
            onClick={onConfirm}
            disabled={loading}
          >
            {loading ? 'Memproses...' : confirmText}
          </button>
        </div>
      </div>
    </div>
  );
}
