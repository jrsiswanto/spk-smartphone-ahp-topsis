import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Smartphone,
  SlidersHorizontal,
  Users,
  History,
  BarChart3,
  Activity,
  ArrowRight,
  X,
} from 'lucide-react';
import { apiFetch, formatNumber, formatTanggal } from '../../api';
import { useToast } from '../../components/Toast';

export default function AdminDashboard() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [activeInfo, setActiveInfo] = useState(null);
  const { showToast } = useToast();

  useEffect(() => {
    let mounted = true;
    async function load() {
      try {
        const res = await apiFetch('dashboard.php');
        if (mounted && res.success) {
          setData(res.data);
        } else if (mounted) {
          showToast(res.message || 'Gagal memuat dashboard admin.', 'error');
        }
      } catch (err) {
        if (mounted) showToast(err.message, 'error');
      } finally {
        if (mounted) setLoading(false);
      }
    }
    load();
    return () => {
      mounted = false;
    };
  }, [showToast]);

  if (loading) {
    return (
      <div className="empty-state">
        <div className="spinner" />
        <p>Memuat statistik administrator...</p>
      </div>
    );
  }

  const kpi = data?.kpi || {};
  const merekChart = data?.merek_chart || [];
  const aktivitas = data?.aktivitas_terbaru || [];
  const maxMerek = merekChart.length > 0 ? Math.max(...merekChart.map((m) => m.jumlah), 1) : 1;

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Dashboard Administrator</h2>
          <p>Ringkasan data master smartphone, kriteria, akun pengguna, dan aktivitas perhitungan SPK.</p>
        </div>
      </div>

      <div className="kpi-grid">
        <button type="button" className="kpi-card kpi-card-interactive" onClick={() => setActiveInfo({ title: 'Smartphone Aktif', text: 'Jumlah smartphone yang aktif dan dapat dipilih sebagai alternatif dalam proses rekomendasi. Total tercatat juga mencakup data yang dinonaktifkan.' })}>
          <div>
            <div className="kpi-label">Smartphone Aktif</div>
            <div className="kpi-value">{kpi.total_smartphone_aktif ?? 0}</div>
            <div className="kpi-sub">Total tercatat: {kpi.total_smartphone_semua ?? 0} unit</div>
          </div>
          <div className="kpi-icon blue">
            <Smartphone size={20} />
          </div>
        </button>

        <button type="button" className="kpi-card kpi-card-interactive" onClick={() => setActiveInfo({ title: 'Kriteria Aktif', text: 'Kriteria yang dipakai untuk membandingkan alternatif smartphone. Kelengkapan nilai menunjukkan persentase data spesifikasi yang sudah terisi untuk perhitungan.' })}>
          <div>
            <div className="kpi-label">Kriteria Aktif</div>
            <div className="kpi-value">{kpi.total_kriteria_aktif ?? 0}</div>
            <div className="kpi-sub">
              Kelengkapan nilai: <strong>{kpi.kelengkapan_nilai_persen ?? 100}%</strong>
            </div>
          </div>
          <div className="kpi-icon green">
            <SlidersHorizontal size={20} />
          </div>
        </button>

        <button type="button" className="kpi-card kpi-card-interactive" onClick={() => setActiveInfo({ title: 'Pengguna Terdaftar', text: 'Jumlah akun dengan peran pengguna yang terdaftar. Angka aktif menunjukkan akun yang dapat masuk dan menggunakan sistem.' })}>
          <div>
            <div className="kpi-label">Pengguna Terdaftar</div>
            <div className="kpi-value">{kpi.total_pengguna ?? 0}</div>
            <div className="kpi-sub">Aktif: {kpi.total_pengguna_aktif ?? 0} akun</div>
          </div>
          <div className="kpi-icon amber">
            <Users size={20} />
          </div>
        </button>

        <button type="button" className="kpi-card kpi-card-interactive" onClick={() => setActiveInfo({ title: 'Total Perhitungan TOPSIS', text: 'Jumlah seluruh perhitungan rekomendasi yang sudah dijalankan dan tersimpan oleh semua pengguna.' })}>
          <div>
            <div className="kpi-label">Total Perhitungan TOPSIS</div>
            <div className="kpi-value">{kpi.total_perhitungan ?? 0}</div>
            <div className="kpi-sub">Seluruh riwayat pengguna</div>
          </div>
          <div className="kpi-icon blue">
            <History size={20} />
          </div>
        </button>
      </div>

      {activeInfo && (
        <div className="modal-overlay" onClick={() => setActiveInfo(null)}>
          <div className="modal-box" role="dialog" aria-modal="true" aria-labelledby="admin-kpi-title" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header"><h3 id="admin-kpi-title">{activeInfo.title}</h3><button type="button" className="btn btn-xs btn-secondary" aria-label="Tutup" onClick={() => setActiveInfo(null)}><X size={15} /></button></div>
            <div className="modal-body"><p>{activeInfo.text}</p></div>
            <div className="modal-footer"><button type="button" className="btn btn-primary" onClick={() => setActiveInfo(null)}>Mengerti</button></div>
          </div>
        </div>
      )}

      <div className="grid-2">
        {/* Grafik Jumlah HP per Merek */}
        <div className="card">
          <div className="card-header">
            <h3>
              <BarChart3 size={17} /> Distribusi Smartphone Aktif per Merek
            </h3>
            <Link to="/admin/smartphone" className="btn btn-xs btn-secondary">
              Lihat Semua <ArrowRight size={13} />
            </Link>
          </div>
          <div className="card-body">
            {merekChart.length === 0 ? (
              <div className="empty-state" style={{ padding: 20 }}>
                <p>Belum ada data smartphone aktif.</p>
              </div>
            ) : (
              <div className="bar-chart">
                {merekChart.map((m, idx) => (
                  <div className="bar-row" key={m.merek}>
                    <div className="bar-label">{m.merek}</div>
                    <div className="bar-track">
                      <div
                        className={`bar-fill ${idx === 0 ? 'rank-1' : ''}`}
                        style={{ width: `${Math.max(8, (m.jumlah / maxMerek) * 100)}%` }}
                      />
                    </div>
                    <div className="bar-value">{m.jumlah} unit</div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>

        {/* Aktivitas Perhitungan Terbaru */}
        <div className="card">
          <div className="card-header">
            <h3>
              <Activity size={17} /> Aktivitas Perhitungan Terbaru
            </h3>
            <Link to="/admin/riwayat" className="btn btn-xs btn-secondary">
              Rekap Lengkap <ArrowRight size={13} />
            </Link>
          </div>
          <div className="card-body" style={{ padding: aktivitas.length ? 0 : 20 }}>
            {aktivitas.length === 0 ? (
              <div className="empty-state" style={{ padding: 24 }}>
                <p>Belum ada pengguna yang menjalankan perhitungan TOPSIS.</p>
              </div>
            ) : (
              <div className="table-wrap">
                <table className="data-table">
                  <thead>
                    <tr>
                      <th>Pengguna</th>
                      <th>Peringkat #1</th>
                      <th className="num">Nilai V</th>
                      <th>Waktu</th>
                    </tr>
                  </thead>
                  <tbody>
                    {aktivitas.map((act) => (
                      <tr key={act.id}>
                        <td>
                          <strong>{act.nama_user}</strong>
                          <div style={{ fontSize: 11.5, color: '#64748b' }}>
                            {act.jumlah_alternatif} kandidat
                          </div>
                        </td>
                        <td>
                          {act.top1_model ? (
                            <>
                              <strong>{act.top1_kode}</strong> {act.top1_model}
                            </>
                          ) : (
                            '-'
                          )}
                        </td>
                        <td className="num">
                          <strong>
                            {act.top1_nilai_v !== null ? formatNumber(act.top1_nilai_v, 4) : '-'}
                          </strong>
                        </td>
                        <td style={{ fontSize: 12, color: '#64748b' }}>
                          {formatTanggal(act.tanggal)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
