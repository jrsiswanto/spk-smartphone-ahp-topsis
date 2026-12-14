import React, { useCallback, useEffect, useState } from 'react';
import {
  Table2,
  Save,
  Upload,
  Download,
  Search,
  X,
  CheckCircle2,
  AlertCircle,
  AlertTriangle,
} from 'lucide-react';
import { apiFetch, downloadCsv } from '../../api';
import { useToast } from '../../components/Toast';
import ModalHapus from '../../components/ModalHapus';

export default function NilaiAdmin() {
  const [kriteria, setKriteria] = useState([]);
  const [rows, setRows] = useState([]);
  const [belumLengkap, setBelumLengkap] = useState(0);
  const [search, setSearch] = useState('');
  const [loading, setLoading] = useState(true);

  // Melacak baris yang diubah secara lokal: { [alternatif_id]: { [kriteria_id]: value } }
  const [edited, setEdited] = useState({});
  const [savingId, setSavingId] = useState(null);
  const [savingAll, setSavingAll] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deletingValue, setDeletingValue] = useState(false);

  // Import CSV Modal
  const [importOpen, setImportOpen] = useState(false);
  const [csvFile, setCsvFile] = useState(null);
  const [previewReport, setPreviewReport] = useState(null);
  const [importing, setImporting] = useState(false);
  const [importReport, setImportReport] = useState(null);

  const { showToast } = useToast();

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (search.trim()) params.append('search', search.trim());
      const res = await apiFetch(`nilai.php?${params.toString()}`);
      if (res.success) {
        setKriteria(res.data.kriteria || []);
        setRows(res.data.rows || []);
        setBelumLengkap(res.data.belum_lengkap || 0);
        setEdited({});
      } else {
        showToast(res.message || 'Gagal memuat matriks nilai.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }, [search, showToast]);

  useEffect(() => {
    const t = setTimeout(loadData, 200);
    return () => clearTimeout(t);
  }, [loadData]);

  function handleCellChange(altId, kritId, val) {
    setRows((prev) =>
      prev.map((r) =>
        r.id === altId ? { ...r, nilai: { ...r.nilai, [kritId]: val } } : r
      )
    );
    setEdited((prev) => ({
      ...prev,
      [altId]: { ...(prev[altId] || {}), [kritId]: val },
    }));
  }

  function activeEditedValues(valueMap) {
    return Object.fromEntries(
      kriteria
        .filter((criterion) => Object.prototype.hasOwnProperty.call(valueMap || {}, criterion.id))
        .map((criterion) => [criterion.id, valueMap[criterion.id]])
    );
  }

  async function saveRow(row) {
    const nilaiAktifDiubah = activeEditedValues(edited[row.id]);
    if (Object.keys(nilaiAktifDiubah).length === 0) return;
    setSavingId(row.id);
    try {
      const res = await apiFetch('nilai.php', {
        method: 'POST',
        body: JSON.stringify({
          alternatif_id: row.id,
          nilai: nilaiAktifDiubah,
        }),
      });
      if (!res.success) {
        showToast(res.message || 'Gagal menyimpan nilai.', 'error');
        return;
      }
      setEdited((prev) => {
        const next = { ...prev };
        delete next[row.id];
        return next;
      });
      showToast(`Nilai kriteria untuk ${row.kode} (${row.model}) berhasil disimpan.`, 'success');
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setSavingId(null);
    }
  }

  async function saveAllEdited() {
    const ids = Object.keys(edited);
    if (ids.length === 0) return;
    setSavingAll(true);
    try {
      const items = ids.map((id) => ({
        alternatif_id: Number(id),
        nilai: activeEditedValues(edited[id]),
      })).filter((item) => Object.keys(item.nilai).length > 0);
      if (items.length === 0) return;
      const res = await apiFetch('nilai.php', {
        method: 'POST',
        body: JSON.stringify({ items }),
      });
      if (!res.success) {
        showToast(res.message || 'Gagal menyimpan perubahan massal.', 'error');
        return;
      }
      showToast(res.message, 'success');
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setSavingAll(false);
    }
  }

  async function deleteValue() {
    if (!deleteTarget) return;
    setDeletingValue(true);
    try {
      const res = await apiFetch('nilai.php', {
        method: 'DELETE',
        body: JSON.stringify({
          alternatif_id: deleteTarget.alternatif_id,
          kriteria_id: deleteTarget.kriteria_id,
        }),
      });
      if (!res.success) {
        showToast(res.message || 'Gagal menghapus nilai.', 'error');
        return;
      }
      showToast(res.message, 'success');
      setDeleteTarget(null);
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setDeletingValue(false);
    }
  }

  async function handleDownloadTemplate() {
    try {
      await downloadCsv('nilai.php?action=template_csv', 'template_import_nilai.csv');
      showToast('Template CSV matriks nilai berhasil diunduh.', 'success');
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
      const res = await apiFetch(`nilai.php?action=${action}`, {
        method: 'POST',
        body: fd,
      });
      if (!res.success) {
        showToast(res.message || 'Gagal memproses file nilai.', 'error');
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

  const dirtyCount = Object.keys(edited).length;

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Matriks Nilai Kriteria (Alternatif × Kriteria)</h2>
          <p>
            Kelola nilai spesifikasi numerik seluruh smartphone aktif yang digunakan sebagai matriks
            keputusan (X) pada metode TOPSIS.
          </p>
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
            <Upload size={15} /> Import CSV/Excel Nilai
          </button>
          {dirtyCount > 0 && (
            <button
              type="button"
              className="btn btn-primary"
              onClick={saveAllEdited}
              disabled={savingAll}
            >
              <Save size={15} /> {savingAll ? 'Menyimpan...' : `Simpan ${dirtyCount} Baris Diubah`}
            </button>
          )}
        </div>
      </div>

      {belumLengkap > 0 && (
        <div className="alert alert-warning">
          <AlertTriangle size={18} style={{ flexShrink: 0, marginTop: 2 }} />
          <div>
            Terdapat <strong>{belumLengkap} smartphone aktif</strong> yang belum memiliki nilai
            lengkap untuk seluruh kriteria aktif. Smartphone dengan nilai belum lengkap tidak akan
            diikutsertakan dalam perhitungan TOPSIS.
          </div>
        </div>
      )}

      <div className="card">
        <div className="card-body">
          <div className="filter-bar" style={{ marginBottom: 0 }}>
            <div className="search-box">
              <Search size={16} />
              <input
                type="text"
                className="form-control"
                placeholder="Cari kode, merek, atau model smartphone..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
            </div>
            <span className="badge badge-blue" style={{ padding: '7px 12px' }}>
              {rows.length} Smartphone × {kriteria.length} Kriteria
            </span>
          </div>
        </div>
      </div>

      <div className="card">
        <div className="card-header">
          <h3>
            <Table2 size={17} /> Tabel Input Matriks Penilaian
          </h3>
        </div>
        <div className="card-body" style={{ padding: 0 }}>
          {loading ? (
            <div className="empty-state">
              <div className="spinner" />
              <p>Memuat matriks nilai kriteria...</p>
            </div>
          ) : (
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th style={{ minWidth: 190 }}>Smartphone</th>
                    {kriteria.map((k) => (
                      <th key={k.id} style={{ minWidth: 120 }}>
                        {k.kode} — {k.nama}
                        <div style={{ fontSize: 10.5, fontWeight: 500, textTransform: 'none' }}>
                          ({k.satuan}, {k.jenis})
                        </div>
                      </th>
                    ))}
                    <th className="center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r) => {
                    const isDirty = Boolean(edited[r.id]);
                    return (
                      <tr key={r.id} className={isDirty ? 'row-highlight' : ''}>
                        <td>
                          <strong>{r.kode}</strong>
                        </td>
                        <td>
                          <strong>{r.model}</strong>
                          <div style={{ fontSize: 11.5, color: '#64748b' }}>{r.merek}</div>
                        </td>
                        {kriteria.map((k) => (
                          <td key={k.id}>
                            <div style={{ display: 'flex', gap: 4, alignItems: 'center' }}>
                              <input
                                type="number"
                                step="any"
                                min="0"
                                className="form-control form-control-sm"
                                style={{ minWidth: 84, textAlign: 'right' }}
                                value={r.nilai?.[k.id] ?? ''}
                                onChange={(e) => handleCellChange(r.id, k.id, e.target.value)}
                              />
                              <button
                                type="button"
                                className="btn btn-xs btn-secondary"
                                title={`Hapus nilai ${k.nama} untuk ${r.model}`}
                                aria-label={`Hapus nilai ${k.nama} untuk ${r.model}`}
                                disabled={r.nilai?.[k.id] === undefined || r.nilai?.[k.id] === null}
                                onClick={() =>
                                  setDeleteTarget({
                                    alternatif_id: r.id,
                                    kriteria_id: k.id,
                                    nama: k.nama,
                                    model: r.model,
                                  })
                                }
                              >
                                <X size={12} />
                              </button>
                            </div>
                          </td>
                        ))}
                        <td className="center">
                          <button
                            type="button"
                            className={`btn btn-xs ${isDirty ? 'btn-primary' : 'btn-secondary'}`}
                            onClick={() => saveRow(r)}
                            disabled={savingId === r.id}
                          >
                            <Save size={13} /> {savingId === r.id ? '...' : 'Simpan'}
                          </button>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
        </div>

      <ModalHapus
        open={Boolean(deleteTarget)}
        title="Hapus Nilai Alternatif"
        message={
          deleteTarget
            ? `Hapus nilai ${deleteTarget.nama} untuk ${deleteTarget.model}? Smartphone tersebut tidak akan masuk perhitungan TOPSIS sampai nilainya diisi kembali.`
            : ''
        }
        onConfirm={deleteValue}
        onClose={() => setDeleteTarget(null)}
        loading={deletingValue}
      />
      </div>

      {/* Modal Import CSV Nilai */}
      {importOpen && (
        <div className="modal-overlay" onClick={() => setImportOpen(false)}>
          <div className="modal-box modal-lg" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>Import CSV/Excel Matriks Nilai Kriteria</h3>
              <button className="btn btn-xs btn-secondary" onClick={() => setImportOpen(false)}>
                <X size={15} />
              </button>
            </div>
            <form onSubmit={handleImportCsv}>
              <div className="modal-body">
                <div className="alert alert-info">
                  <div>
                    Format header CSV: <code>kode,{kriteria.map((k) => k.kode).join(',')}</code>.
                    Nilai akan otomatis memperbarui matriks penilaian smartphone berdasarkan kolom{' '}
                    <code>kode</code>.
                  </div>
                </div>

                <div style={{ marginBottom: 16 }}>
                  <button
                    type="button"
                    className="btn btn-sm btn-secondary"
                    onClick={handleDownloadTemplate}
                  >
                    <Download size={14} /> Unduh Template CSV Nilai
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
                        <strong>Laporan Import Nilai:</strong> Total {importReport.total_baris} baris
                        • Berhasil: <strong>{importReport.berhasil}</strong> • Gagal:{' '}
                        <strong>{importReport.gagal}</strong>
                      </div>
                    </div>

                    {importReport.detail_gagal?.length > 0 && (
                      <div className="table-wrap" style={{ maxHeight: 200, overflowY: 'auto' }}>
                        <table className="data-table">
                          <thead>
                            <tr>
                              <th>Baris</th>
                              <th>Kode</th>
                              <th>Alasan</th>
                            </tr>
                          </thead>
                          <tbody>
                            {importReport.detail_gagal.map((g, i) => (
                              <tr key={i}>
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
    </div>
  );
}
