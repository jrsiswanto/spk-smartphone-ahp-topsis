import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  History,
  Eye,
  Download,
  Trash2,
  FileSpreadsheet,
  Sparkles,
  X,
} from 'lucide-react';
import { apiFetch, downloadCsv, formatNumber, formatRupiah, formatTanggal } from '../../api';
import { useToast } from '../../components/Toast';
import ModalHapus from '../../components/ModalHapus';

export default function RiwayatUserPage() {
  const [list, setList] = useState([]);
  const [loading, setLoading] = useState(true);
  const [detail, setDetail] = useState(null);
  const [loadingDetail, setLoadingDetail] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);
  const { showToast } = useToast();

  const loadRiwayat = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiFetch('riwayat.php');
      if (res.success) {
        setList(res.data || []);
      } else {
        showToast(res.message || 'Gagal memuat riwayat.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadRiwayat();
  }, [loadRiwayat]);

  async function openDetail(id) {
    setLoadingDetail(true);
    try {
      const res = await apiFetch(`riwayat.php?id=${id}`);
      if (res.success) {
        setDetail(res.data);
      } else {
        showToast(res.message || 'Gagal memuat detail riwayat.', 'error');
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
      showToast('File CSV riwayat berhasil diunduh.', 'success');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async function confirmDelete() {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      const res = await apiFetch(`riwayat.php?id=${deleteTarget.id}`, { method: 'DELETE' });
      if (res.success) {
        showToast('Riwayat perhitungan berhasil dihapus.', 'success');
        setDeleteTarget(null);
        loadRiwayat();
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
          <h2>Riwayat Rekomendasi Saya</h2>
          <p>Lihat kembali seluruh hasil perhitungan TOPSIS sebelumnya, langkah hitung, dan ekspor CSV.</p>
        </div>
        <Link to="/rekomendasi" className="btn btn-primary">
          <Sparkles size={16} /> Rekomendasi Baru
        </Link>
      </div>

      <div className="card">
        <div className="card-header">
          <h3>
            <History size={17} /> Daftar Riwayat ({list.length})
          </h3>
        </div>
        <div className="card-body" style={{ padding: 0 }}>
          {loading ? (
            <div className="empty-state">
              <div className="spinner" />
              <p>Memuat riwayat perhitungan...</p>
            </div>
          ) : list.length === 0 ? (
            <div className="empty-state">
              <History size={34} />
              <h4>Belum Ada Riwayat</h4>
              <p>Jalankan pencarian rekomendasi TOPSIS untuk menyimpan riwayat perhitungan.</p>
              <Link to="/rekomendasi" className="btn btn-primary" style={{ marginTop: 12 }}>
                Mulai Cari Rekomendasi
              </Link>
            </div>
          ) : (
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Tanggal</th>
                    <th>Filter Digunakan</th>
                    <th className="center">Kandidat</th>
                    <th>Peringkat #1</th>
                    <th className="num">Nilai V (#1)</th>
                    <th className="center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {list.map((row) => (
                    <tr key={row.id}>
                      <td>
                        <strong>#{row.id}</strong>
                      </td>
                      <td>{formatTanggal(row.tanggal)}</td>
                      <td style={{ fontSize: 12.5 }}>
                        {row.filter?.max_harga ? `≤ ${formatRupiah(row.filter.max_harga)}` : 'Semua Harga'}
                        {' • '}
                        {row.filter?.min_ram ? `RAM ≥ ${row.filter.min_ram}GB` : 'Semua RAM'}
                        {row.filter?.merek ? ` • ${row.filter.merek}` : ''}
                      </td>
                      <td className="center">
                        <span className="badge badge-blue">{row.jumlah_alternatif} HP</span>
                      </td>
                      <td>
                        {row.top1_model ? (
                          <>
                            <strong>
                              {row.top1_kode} — {row.top1_model}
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
                            title="Lihat Ringkasan Ranking"
                          >
                            <Eye size={13} /> Detail
                          </button>
                          <Link
                            to={`/rekomendasi/${row.id}/langkah`}
                            className="btn btn-xs btn-secondary"
                            title="Lihat Langkah X -> V"
                          >
                            <FileSpreadsheet size={13} /> Langkah
                          </Link>
                          <button
                            type="button"
                            className="btn btn-xs btn-success"
                            onClick={() => handleExport(row.id)}
                            title="Export CSV"
                          >
                            <Download size={13} /> CSV
                          </button>
                          <button
                            type="button"
                            className="btn btn-xs btn-danger-outline"
                            onClick={() => setDeleteTarget(row)}
                            title="Hapus Riwayat"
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

      {/* Modal Detail Riwayat (U-10) */}
      {(detail || loadingDetail) && (
        <div className="modal-overlay" onClick={() => setDetail(null)}>
          <div className="modal-box modal-lg" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>Detail Riwayat Perhitungan #{detail?.id}</h3>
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
                <>
                  <div style={{ marginBottom: 14, fontSize: 13, color: '#475569' }}>
                    Tanggal: <strong>{formatTanggal(detail.tanggal)}</strong> • Jumlah Kandidat:{' '}
                    <strong>{detail.jumlah_alternatif} HP</strong>
                  </div>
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
                                className={`badge ${
                                  r.peringkat === 1 ? 'badge-green' : 'badge-gray'
                                }`}
                              >
                                #{r.peringkat}
                              </span>
                            </td>
                            <td>
                              <strong>
                                {r.kode} — {r.model}
                              </strong>{' '}
                              <span style={{ color: '#64748b', fontSize: 12 }}>({r.merek})</span>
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
                </>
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
        message={`Anda yakin ingin menghapus riwayat perhitungan #${deleteTarget?.id} (${formatTanggal(
          deleteTarget?.tanggal
        )})? Tindakan ini tidak dapat dibatalkan.`}
        loading={deleting}
        onConfirm={confirmDelete}
        onClose={() => setDeleteTarget(null)}
      />
    </div>
  );
}
