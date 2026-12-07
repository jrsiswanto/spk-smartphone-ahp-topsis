import React, { useCallback, useEffect, useState } from 'react';
import {
  Plus,
  Pencil,
  Trash2,
  Upload,
  Download,
  Search,
  Smartphone,
  X,
  CheckCircle2,
  AlertCircle,
} from 'lucide-react';
import { apiFetch, downloadCsv, formatRupiah, resolveBackendAsset } from '../../api';
import { useToast } from '../../components/Toast';
import SmartphoneImage from '../../components/SmartphoneImage';
import ModalHapus from '../../components/ModalHapus';

const EMPTY_FORM = {
  id: null,
  kode: '',
  merek: '',
  model: '',
  chipset: '',
  tahun_rilis: 2024,
  status_aktif: 1,
  nilai: {},
};

export default function SmartphoneAdmin() {
  const [items, setItems] = useState([]);
  const [kriteria, setKriteria] = useState([]);
  const [merekList, setMerekList] = useState([]);
  const [search, setSearch] = useState('');
  const [merekFilter, setMerekFilter] = useState('');
  const [loading, setLoading] = useState(true);

  // Modal Tambah/Edit
  const [modalOpen, setModalOpen] = useState(false);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);
  const [imageFile, setImageFile] = useState(null);
  const [imagePreview, setImagePreview] = useState('');
  const [removeImage, setRemoveImage] = useState(false);

  // Modal Import CSV
  const [importOpen, setImportOpen] = useState(false);
  const [csvFile, setCsvFile] = useState(null);
  const [previewReport, setPreviewReport] = useState(null);
  const [importing, setImporting] = useState(false);
  const [importReport, setImportReport] = useState(null);

  // Modal Hapus
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);

  const { showToast } = useToast();

  useEffect(() => {
    if (!imageFile) {
      setImagePreview('');
      return undefined;
    }
    const previewUrl = URL.createObjectURL(imageFile);
    setImagePreview(previewUrl);
    return () => URL.revokeObjectURL(previewUrl);
  }, [imageFile]);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (search.trim()) params.append('search', search.trim());
      if (merekFilter) params.append('merek', merekFilter);

      const res = await apiFetch(`smartphone.php?${params.toString()}`);
      if (res.success) {
        setItems(res.data.items || []);
        setKriteria(res.data.kriteria || []);
        setMerekList(res.data.merek_list || []);
      } else {
        showToast(res.message || 'Gagal memuat data smartphone.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }, [search, merekFilter, showToast]);

  useEffect(() => {
    const t = setTimeout(loadData, 200);
    return () => clearTimeout(t);
  }, [loadData]);

  function openAdd() {
    const nextNum = items.length + 1;
    setForm({
      ...EMPTY_FORM,
      kode: `A${String(nextNum).padStart(2, '0')}`,
      nilai: {},
    });
    setImageFile(null);
    setRemoveImage(false);
    setModalOpen(true);
  }

  function openEdit(hp) {
    setForm({
      id: hp.id,
      kode: hp.kode,
      merek: hp.merek,
      model: hp.model,
      chipset: hp.chipset,
      tahun_rilis: hp.tahun_rilis,
      status_aktif: hp.status_aktif,
      nilai: { ...(hp.nilai || {}) },
      gambar: hp.gambar || null,
    });
    setImageFile(null);
    setRemoveImage(false);
    setModalOpen(true);
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setSaving(true);
    try {
      const isEdit = Boolean(form.id);
      const body = new FormData();
      Object.entries(form).forEach(([key, value]) => {
        if (key === 'nilai' || key === 'gambar') return;
        body.append(key, value ?? '');
      });
      body.append('nilai', JSON.stringify(form.nilai || {}));
      body.append('hapus_gambar', removeImage ? '1' : '0');
      if (imageFile) body.append('gambar', imageFile);
      const res = await apiFetch(isEdit ? 'smartphone.php?action=update' : 'smartphone.php', {
        method: 'POST',
        body,
      });
      if (!res.success) {
        showToast(res.message || 'Gagal menyimpan smartphone.', 'error');
        return;
      }
      showToast(res.message, 'success');
      setModalOpen(false);
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setSaving(false);
    }
  }

  async function handleDelete() {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      const res = await apiFetch(`smartphone.php?id=${deleteTarget.id}`, { method: 'DELETE' });
      if (!res.success) {
        showToast(res.message || 'Gagal menghapus smartphone.', 'error');
        return;
      }
      showToast(res.message, 'success');
      setDeleteTarget(null);
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setDeleting(false);
    }
  }

  async function handleDownloadTemplate() {
    try {
      await downloadCsv('smartphone.php?action=template_csv', 'template_import_smartphone.csv');
      showToast('Template CSV smartphone berhasil diunduh.', 'success');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async function handleImportCsv(e) {
    e.preventDefault();
    if (!csvFile) {
      showToast('Pilih file CSV atau XLSX terlebih dahulu.', 'error');
      return;
    }
    setImporting(true);
    try {
      const fd = new FormData();
      fd.append('file', csvFile);
      const action = previewReport ? 'import_csv' : 'preview_import';
      const res = await apiFetch(`smartphone.php?action=${action}`, {
        method: 'POST',
        body: fd,
      });
      if (!res.success) {
        showToast(res.message || 'Gagal memproses file import.', 'error');
        return;
      }
      if (action === 'preview_import') {
        setPreviewReport(res.data);
        setImportReport(null);
        showToast(res.data?.validasi?.errors?.length ? `Ditemukan ${res.data.validasi.errors.length} kesalahan; import diblokir.` : 'Pratinjau valid. Periksa sebelum melanjutkan import.', res.data?.validasi?.errors?.length ? 'error' : 'success');
        return;
      }
      setImportReport(res.data);
      setPreviewReport(null);
      showToast(res.message, 'success');
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setImporting(false);
    }
  }

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Manajemen Data Smartphone</h2>
          <p>Kelola alternatif smartphone (A01–A50+), tambah satuan, atau import massal dari CSV.</p>
        </div>
        <div className="page-actions">
          <button
            type="button"
            className="btn btn-secondary"
            onClick={() => {
              setImportReport(null);
              setPreviewReport(null);
              setCsvFile(null);
              setImportOpen(true);
            }}
          >
            <Upload size={15} /> Import CSV
          </button>
          <button type="button" className="btn btn-primary" onClick={openAdd}>
            <Plus size={15} /> Tambah Smartphone
          </button>
        </div>
      </div>

      <div className="card">
        <div className="card-body">
          <div className="filter-bar" style={{ marginBottom: 0 }}>
            <div className="search-box">
              <Search size={16} />
              <input
                type="text"
                className="form-control"
                placeholder="Cari kode, merek, model, atau chipset..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
            </div>
            <select
              className="form-control"
              style={{ width: 180 }}
              value={merekFilter}
              onChange={(e) => setMerekFilter(e.target.value)}
            >
              <option value="">Semua Merek</option>
              {merekList.map((m) => (
                <option key={m} value={m}>
                  {m}
                </option>
              ))}
            </select>
            <span className="badge badge-blue" style={{ padding: '7px 12px' }}>
              {items.length} Data
            </span>
          </div>
        </div>
      </div>

      <div className="card">
        <div className="card-header">
          <h3>
            <Smartphone size={17} /> Daftar Alternatif Smartphone
          </h3>
        </div>
        <div className="card-body" style={{ padding: 0 }}>
          {loading ? (
            <div className="empty-state">
              <div className="spinner" />
              <p>Memuat data smartphone...</p>
            </div>
          ) : items.length === 0 ? (
            <div className="empty-state">
              <p>Tidak ada smartphone yang cocok dengan pencarian.</p>
            </div>
          ) : (
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th className="center">Gambar</th>
                    <th>Kode</th>
                    <th>Merek</th>
                    <th>Model</th>
                    <th>Chipset</th>
                    <th className="center">Tahun</th>
                    <th className="num">Harga (C1)</th>
                    <th className="center">Status</th>
                    <th className="center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((hp) => (
                    <tr key={hp.id}>
                      <td className="center"><SmartphoneImage brand={hp.merek} model={hp.model} image={hp.gambar} compact /></td>
                      <td>
                        <strong>{hp.kode}</strong>
                      </td>
                      <td>{hp.merek}</td>
                      <td>
                        <strong>{hp.model}</strong>
                      </td>
                      <td>{hp.chipset}</td>
                      <td className="center">{hp.tahun_rilis}</td>
                      <td className="num">{formatRupiah(hp.nilai_by_kode?.C1)}</td>
                      <td className="center">
                        <span
                          className={`badge ${hp.status_aktif === 1 ? 'badge-green' : 'badge-gray'}`}
                        >
                          {hp.status_aktif === 1 ? 'Aktif' : 'Nonaktif'}
                        </span>
                      </td>
                      <td className="center">
                        <div style={{ display: 'inline-flex', gap: 6 }}>
                          <button
                            type="button"
                            className="btn btn-xs btn-secondary"
                            onClick={() => openEdit(hp)}
                          >
                            <Pencil size={13} /> Edit
                          </button>
                          <button
                            type="button"
                            className="btn btn-xs btn-danger-outline"
                            onClick={() => setDeleteTarget(hp)}
                          >
                            <Trash2 size={13} /> Hapus
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </div>

      {/* Modal Tambah / Edit Smartphone */}
      {modalOpen && (
        <div className="modal-overlay" onClick={() => setModalOpen(false)}>
          <div className="modal-box modal-lg" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>{form.id ? `Edit Smartphone (${form.kode})` : 'Tambah Smartphone Baru'}</h3>
              <button className="btn btn-xs btn-secondary" onClick={() => setModalOpen(false)}>
                <X size={15} />
              </button>
            </div>
            <form onSubmit={handleSubmit}>
              <div className="modal-body">
                <div className="grid-3">
                  <div className="form-group">
                    <label>Kode</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="A51"
                      value={form.kode}
                      onChange={(e) => setForm({ ...form, kode: e.target.value.toUpperCase() })}
                      required
                    />
                  </div>
                  <div className="form-group">
                    <label>Merek</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Samsung / Apple / Xiaomi"
                      value={form.merek}
                      onChange={(e) => setForm({ ...form, merek: e.target.value })}
                      required
                    />
                  </div>
                  <div className="form-group">
                    <label>Tahun Rilis</label>
                    <input
                      type="number"
                      className="form-control"
                      min="2000"
                      max="2100"
                      value={form.tahun_rilis}
                      onChange={(e) => setForm({ ...form, tahun_rilis: Number(e.target.value) })}
                      required
                    />
                  </div>
                </div>

                <div className="grid-2">
                  <div className="form-group">
                    <label>Model Smartphone</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Galaxy S25 256GB"
                      value={form.model}
                      onChange={(e) => setForm({ ...form, model: e.target.value })}
                      required
                    />
                  </div>
                  <div className="form-group">
                    <label>Chipset</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Snapdragon 8 Elite"
                      value={form.chipset}
                      onChange={(e) => setForm({ ...form, chipset: e.target.value })}
                      required
                    />
                  </div>
                </div>

                <div className="form-group">
                  <label htmlFor="smartphone-image">Foto Smartphone</label>
                  <div className="smartphone-image-editor">
                    {imagePreview || form.gambar ? (
                      <img
                        src={imagePreview || resolveBackendAsset(form.gambar)}
                        alt={`Foto ${form.merek} ${form.model}`}
                      />
                    ) : (
                      <SmartphoneImage brand={form.merek} model={form.model} />
                    )}
                    <div className="smartphone-image-controls">
                      <input
                        id="smartphone-image"
                        type="file"
                        className="form-control"
                        accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                        onChange={(e) => {
                          setImageFile(e.target.files?.[0] || null);
                          setRemoveImage(false);
                        }}
                      />
                      <small>JPG, PNG, atau WebP. Ukuran maksimal 5 MB.</small>
                      {(form.gambar || imageFile) && (
                        <button
                          type="button"
                          className="btn btn-xs btn-danger-outline"
                          onClick={() => {
                            setImageFile(null);
                            setRemoveImage(Boolean(form.id));
                            setForm((current) => ({ ...current, gambar: null }));
                          }}
                        >
                          Hapus foto
                        </button>
                      )}
                    </div>
                  </div>
                </div>

                <div className="form-group">
                  <label>Status Aktif</label>
                  <select
                    className="form-control"
                    value={form.status_aktif}
                    onChange={(e) => setForm({ ...form, status_aktif: Number(e.target.value) })}
                  >
                    <option value={1}>Aktif</option>
                    <option value={0}>Nonaktif (Soft Delete)</option>
                  </select>
                </div>

                <hr style={{ border: 0, borderTop: '1px solid #e2e8f0', margin: '14px 0' }} />
                <div style={{ fontWeight: 700, marginBottom: 10 }}>
                  Nilai Spesifikasi Kriteria (Opsional, dapat diubah di menu Matriks Nilai)
                </div>

                <div className="grid-3">
                  {kriteria.map((k) => (
                    <div className="form-group" key={k.id}>
                      <label>
                        {k.kode} — {k.nama} ({k.satuan})
                      </label>
                      <input
                        type="number"
                        step="any"
                        min="0"
                        className="form-control"
                        placeholder={`Nilai ${k.satuan}`}
                        value={form.nilai?.[k.id] ?? ''}
                        onChange={(e) =>
                          setForm({
                            ...form,
                            nilai: { ...form.nilai, [k.id]: e.target.value },
                          })
                        }
                      />
                    </div>
                  ))}
                </div>
              </div>
              <div className="modal-footer">
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setModalOpen(false)}
                >
                  Batal
                </button>
                <button type="submit" className="btn btn-primary" disabled={saving}>
                  {saving ? 'Menyimpan...' : 'Simpan Smartphone'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Import CSV Massal */}
      {importOpen && (
        <div className="modal-overlay" onClick={() => setImportOpen(false)}>
          <div className="modal-box modal-lg" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>Import Massal Smartphone via CSV/Excel</h3>
              <button className="btn btn-xs btn-secondary" onClick={() => setImportOpen(false)}>
                <X size={15} />
              </button>
            </div>
            <form onSubmit={handleImportCsv}>
              <div className="modal-body">
                <div className="alert alert-info">
                  <div>
                    Gunakan file <code>.csv</code> atau <code>.xlsx</code> dengan header wajib:{' '}
                    <code>kode,merek,model,chipset,tahun_rilis</code> serta opsional kode kriteria (
                    <code>{kriteria.map((k) => k.kode).join(',')}</code>). Baris duplikat atau tidak
                    valid akan otomatis dilewati dan dilaporkan.
                  </div>
                </div>

                <div style={{ marginBottom: 16 }}>
                  <button
                    type="button"
                    className="btn btn-sm btn-secondary"
                    onClick={handleDownloadTemplate}
                  >
                    <Download size={14} /> Unduh Template CSV Smartphone
                  </button>
                </div>

                <div className="form-group">
                  <label>Pilih File CSV atau Excel</label>
                  <input
                    type="file"
                    accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    className="form-control"
                    onChange={(e) => {
                      setCsvFile(e.target.files?.[0] || null);
                      setPreviewReport(null);
                    }}
                    required
                  />
                </div>

                {previewReport && (
                  <div style={{ marginTop: 16 }}>
                    <div className="alert alert-info">
                      Pratinjau {previewReport.rows?.length || 0} dari {previewReport.total_baris} baris.
                      Validasi seluruh isi file dijalankan sebelum penyimpanan.
                    </div>
                    {previewReport.validasi?.errors?.length > 0 && <div className="alert alert-danger"><strong>Kesalahan validasi:</strong><ul>{previewReport.validasi.errors.map((item, i) => <li key={i}>Baris {item.baris}: {item.kode ? `${item.kode} — ` : ''}{item.alasan}</li>)}</ul></div>}
                    <div className="table-wrap" style={{ maxHeight: 240, overflow: 'auto' }}>
                      <table className="data-table">
                        <thead><tr>{previewReport.headers?.map((h, i) => <th key={i}>{h}</th>)}</tr></thead>
                        <tbody>{previewReport.rows?.map((row, ri) => (
                          <tr key={ri}>{row.map((cell, ci) => <td key={ci}>{cell}</td>)}</tr>
                        ))}</tbody>
                      </table>
                    </div>
                  </div>
                )}

                {importReport && (
                  <div style={{ marginTop: 16 }}>
                    <div
                      className={`alert ${
                        importReport.gagal === 0 ? 'alert-success' : 'alert-warning'
                      }`}
                    >
                      {importReport.gagal === 0 ? (
                        <CheckCircle2 size={18} />
                      ) : (
                        <AlertCircle size={18} />
                      )}
                      <div>
                        <strong>Laporan Import CSV:</strong> Total {importReport.total_baris} baris
                        • Berhasil: <strong>{importReport.berhasil}</strong> • Gagal:{' '}
                        <strong>{importReport.gagal}</strong>
                      </div>
                    </div>

                    {importReport.detail_gagal?.length > 0 && (
                      <div className="table-wrap" style={{ maxHeight: 220, overflowY: 'auto' }}>
                        <table className="data-table">
                          <thead>
                            <tr>
                              <th>Baris</th>
                              <th>Kode</th>
                              <th>Alasan Gagal</th>
                            </tr>
                          </thead>
                          <tbody>
                            {importReport.detail_gagal.map((g, idx) => (
                              <tr key={idx}>
                                <td>#{g.baris}</td>
                                <td>
                                  <strong>{g.kode}</strong>
                                </td>
                                <td style={{ color: '#b91c1c' }}>{g.alasan}</td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    )}
                  </div>
                )}
              </div>
              <div className="modal-footer">
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setImportOpen(false)}
                >
                  Tutup
                </button>
                <button type="submit" className="btn btn-primary" disabled={importing || Boolean(previewReport?.validasi?.errors?.length)}>
                  <Upload size={15} />
                  {importing ? 'Memproses...' : previewReport ? 'Konfirmasi Import' : 'Pratinjau Data'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <ModalHapus
        open={Boolean(deleteTarget)}
        title="Hapus / Nonaktifkan Smartphone"
        message={`Anda yakin ingin menghapus smartphone "${deleteTarget?.kode} - ${deleteTarget?.merek} ${deleteTarget?.model}"? Jika sudah pernah dipakai pada riwayat perhitungan, data akan dinonaktifkan (soft delete).`}
        confirmText="Ya, Proses"
        loading={deleting}
        onConfirm={handleDelete}
        onClose={() => setDeleteTarget(null)}
      />
    </div>
  );
}
