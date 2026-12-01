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

  // Import CSV Modal
  const [importOpen, setImportOpen] = useState(false);
  const [csvFile, setCsvFile] = useState(null);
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

  async function saveRow(row) {
    setSavingId(row.id);
    try {
      const res = await apiFetch('nilai.php', {
        method: 'POST',
        body: JSON.stringify({
          alternatif_id: row.id,
          nilai: row.nilai,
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
        nilai: edited[id],
      }));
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
      showToast('Pilih file .csv terlebih dahulu.', 'error');
      return;
    }
    setImporting(true);
    setImportReport(null);
    try {
      const fd = new FormData();
      fd.append('file', csvFile);
      const res = await apiFetch('nilai.php?action=import_csv', {
        method: 'POST',
        body: fd,
      });
      if (!res.success) {
        showToast(res.message || 'Gagal mengimpor CSV nilai.', 'error');
        return;
      }
      setImportReport(res.data);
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
              setCsvFile(null);
              setImportOpen(true);
            }}
          >
            <Upload size={15} /> Import CSV Nilai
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
                            <input
                              type="number"
                              step="any"
                              min="0"
                              className="form-control form-control-sm"
                              style={{ minWidth: 105, textAlign: 'right' }}
                              value={r.nilai?.[k.id] ?? ''}
                              onChange={(e) => handleCellChange(r.id, k.id, e.target.value)}
                            />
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
      </div>

      {/* Modal Import CSV Nilai */}
      {importOpen && (
        <div className="modal-overlay" onClick={() => setImportOpen(false)}>
          <div className="modal-box modal-lg" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>Import CSV Matriks Nilai Kriteria</h3>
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
                  <label>Pilih File CSV</label>
                  <input
                    type="file"
                    accept=".csv,text/csv"
                    className="form-control"
                    onChange={(e) => setCsvFile(e.target.files?.[0] || null)}
                    required
                  />
                </div>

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
                <button type="submit" className="btn btn-primary" disabled={importing}>
                  <Upload size={15} /> {importing ? 'Mengimpor...' : 'Jalankan Import'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
