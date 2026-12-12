import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  History,
  Search,
  Eye,
  FileSpreadsheet,
  Download,
  Trash2,
  X,
} from 'lucide-react';
import { apiFetch, downloadCsv, formatNumber, formatRupiah, formatTanggal } from '../../api';
import { useToast } from '../../components/Toast';
import ModalHapus from '../../components/ModalHapus';

export default function RiwayatAdmin() {
  const [list, setList] = useState([]);
  const [search, setSearch] = useState('');
  const [tanggalDari, setTanggalDari] = useState('');
  const [tanggalSampai, setTanggalSampai] = useState('');
  const [loading, setLoading] = useState(true);

  const [detail, setDetail] = useState(null);
  const [loadingDetail, setLoadingDetail] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);
  const { showToast } = useToast();

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (search.trim()) params.append('search', search.trim());
      if (tanggalDari) params.append('tanggal_dari', tanggalDari);
      if (tanggalSampai) params.append('tanggal_sampai', tanggalSampai);

      const res = await apiFetch(`riwayat.php?${params.toString()}`);
      if (res.success) {
        setList(res.data || []);
      } else {
        showToast(res.message || 'Gagal memuat rekap riwayat.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }, [search, tanggalDari, tanggalSampai, showToast]);

  useEffect(() => {
    const t = setTimeout(loadData, 200);
    return () => clearTimeout(t);
  }, [loadData]);

  async function openDetail(id) {
    setLoadingDetail(true);
    try {
      const res = await apiFetch(`riwayat.php?id=${id}`);
      if (res.success) {
        setDetail(res.data);
      } else {
        showToast(res.message || 'Gagal memuat detail.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoadingDetail(false);
    }
  }

  async function handleExport(id) {
    try {
      await downloadCsv(`riwayat.php?action=export_csv&id=${id}`, `rekomendasi_spk_${id}.csv`);
      showToast('File CSV berhasil diunduh.', 'success');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async function handleDelete() {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      const res = await apiFetch(`riwayat.php?id=${deleteTarget.id}`, { method: 'DELETE' });
      if (res.success) {
        showToast('Riwayat perhitungan berhasil dihapus.', 'success');
        setDeleteTarget(null);
        loadData();
      } else {
        showToast(res.message || 'Gagal menghapus riwayat.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setDeleting(false);
    }
  }

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Rekap Riwayat Perhitungan Semua Pengguna</h2>
          <p>Pantau seluruh riwayat rekomendasi TOPSIS yang dilakukan oleh pengguna sistem.</p>
        </div>
        <span className="badge badge-blue" style={{ padding: '7px 12px', fontSize: 13 }}>
          Total {list.length} Perhitungan
        </span>
      </div>

      <div className="card">
        <div className="card-body">
          <div className="filter-bar" style={{ marginBottom: 0 }}>
            <div className="search-box">
              <Search size={16} />
              <input
                type="text"
                className="form-control"
                placeholder="Cari nama/email pengguna atau smartphone peringkat #1..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
            </div>
            <input
              type="date"
              className="form-control"
              style={{ width: 160 }}
              value={tanggalDari}
              onChange={(e) => setTanggalDari(e.target.value)}
              title="Dari tanggal"
            />
            <input
              type="date"
              className="form-control"
              style={{ width: 160 }}
              value={tanggalSampai}
              onChange={(e) => setTanggalSampai(e.target.value)}
              title="Sampai tanggal"
            />
            {(search || tanggalDari || tanggalSampai) && (
              <button
                type="button"
                className="btn btn-sm btn-secondary"
                onClick={() => {
                  setSearch('');
                  setTanggalDari('');
                  setTanggalSampai('');
                }}
              >
                Reset
              </button>
            )}
          </div>
        </div>
      </div>

      <div className="card">
        <div className="card-header">
          <h3>
            <History size={17} /> Daftar Riwayat Seluruh Pengguna
          </h3>
        </div>
        <div className="card-body" style={{ padding: 0 }}>
          {loading ? (
            <div className="empty-state">
              <div className="spinner" />
              <p>Memuat rekap riwayat...</p>
            </div>
          ) : list.length === 0 ? (
            <div className="empty-state">
              <History size={34} />
              <h4>Belum Ada Riwayat Perhitungan</h4>
              <p>Riwayat akan muncul otomatis setelah pengguna menjalankan rekomendasi TOPSIS.</p>
            </div>
          ) : (
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Pengguna</th>
                    <th>Tanggal</th>
                    <th className="center">Kandidat</th>
                    <th>Peringkat #1</th>
                    <th className="num">Nilai V</th>
                    <th className="center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {list.map((row) => (
                    <tr key={row.id}>
                      <td>
                        <strong>#{row.id}</strong>
                      </td>
                      <td>
                        <strong>{row.nama_user}</strong>
                        <div style={{ fontSize: 12, color: '#64748b' }}>{row.email_user}</div>
                      </td>
                      <td style={{ fontSize: 13 }}>{formatTanggal(row.tanggal)}</td>
                      <td className="center">
                        <span className="badge badge-blue">{row.jumlah_alternatif} HP</span>
                      </td>
                      <td>
                        {row.top1_model ? (
                          <>
                            <strong>
                              {row.top1_kode} ({row.top1_model})
                            </strong>
                            <div style={{ fontSize: 12, color: '#64748b' }}>{row.top1_merek}</div>
                          </>
                        ) : (
                          '-'
                        )}
                      </td>
                      <td className="num">
                        <strong style={{ color: '#059669' }}>
                          {row.top1_nilai_v !== null ? formatNumber(row.top1_nilai_v, 6) : '-'}
                        </strong>
                      </td>
                      <td className="center">
                        <div style={{ display: 'inline-flex', gap: 6 }}>
                          <button
                            type="button"
                            className="btn btn-xs btn-secondary"
                            onClick={() => openDetail(row.id)}
                          >
                            <Eye size={13} /> Detail
                          </button>
                          <Link
                            to={`/rekomendasi/${row.id}/langkah`}
                            className="btn btn-xs btn-secondary"
                          >
                            <FileSpreadsheet size={13} /> Langkah
                          </Link>
                          <button
                            type="button"
                            className="btn btn-xs btn-success"
                            onClick={() => handleExport(row.id)}
                          >
                            <Download size={13} /> CSV
                          </button>
                          <button
                            type="button"
                            className="btn btn-xs btn-danger-outline"
                            onClick={() => setDeleteTarget(row)}
                          >
                            <Trash2 size={13} />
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

      {/* Modal Detail Riwayat */}
      {(detail || loadingDetail) && (
        <div className="modal-overlay" onClick={() => setDetail(null)}>
          <div className="modal-box modal-lg" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>
                Detail Perhitungan #{detail?.id} — {detail?.nama_user}
              </h3>
              <button className="btn btn-xs btn-secondary" onClick={() => setDetail(null)}>
                <X size={15} />
              </button>
            </div>
            <div className="modal-body">
              {loadingDetail ? (
                <div className="empty-state">
                  <div className="spinner" />
                </div>
              ) : (
                <div className="table-wrap">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th className="center">Rank</th>
                        <th>Smartphone</th>
                        <th className="num">Harga</th>
                        <th className="num">D+</th>
                        <th className="num">D-</th>
                        <th className="num">Nilai V</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(detail.ranking || []).map((r) => (
                        <tr
                          key={r.alternatif_id}
                          className={r.peringkat === 1 ? 'row-highlight' : ''}
                        >
                          <td className="center">
                            <span
                              className={`badge ${r.peringkat === 1 ? 'badge-green' : 'badge-gray'}`}
                            >
                              #{r.peringkat}
                            </span>
                          </td>
                          <td>
                            <strong>
                              {r.kode} ({r.model})
                            </strong>{' '}
                            <span style={{ fontSize: 12, color: '#64748b' }}>({r.merek})</span>
                          </td>
                          <td className="num">{formatRupiah(r.harga)}</td>
                          <td className="num">{formatNumber(r.d_plus, 6)}</td>
                          <td className="num">{formatNumber(r.d_minus, 6)}</td>
                          <td className="num">
                            <strong>{formatNumber(r.nilai_v, 6)}</strong>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </div>
            <div className="modal-footer">
              {detail && (
                <>
                  <Link
                    to={`/rekomendasi/${detail.id}/langkah`}
                    className="btn btn-secondary"
                    onClick={() => setDetail(null)}
                  >
                    <FileSpreadsheet size={15} /> Langkah Perhitungan
                  </Link>
                  <button
                    type="button"
                    className="btn btn-success"
                    onClick={() => handleExport(detail.id)}
                  >
                    <Download size={15} /> Export CSV
                  </button>
                </>
              )}
              <button type="button" className="btn btn-primary" onClick={() => setDetail(null)}>
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      <ModalHapus
        open={Boolean(deleteTarget)}
        title="Hapus Riwayat Perhitungan"
        message={`Anda yakin ingin menghapus riwayat perhitungan #${deleteTarget?.id} milik ${deleteTarget?.nama_user}?`}
        loading={deleting}
        onConfirm={handleDelete}
        onClose={() => setDeleteTarget(null)}
      />
    </div>
  );
}
