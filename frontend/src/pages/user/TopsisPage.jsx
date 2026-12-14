import React, { useEffect, useRef, useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import {
  Sparkles,
  Filter,
  Download,
  FileSpreadsheet,
  AlertTriangle,
  Scale,
  Award,
  BarChart3,
  RotateCcw,
} from 'lucide-react';
import { apiFetch, downloadCsv, formatNumber, formatRupiah } from '../../api';
import { useToast } from '../../components/Toast';

export default function TopsisPage() {
  const location = useLocation();
  const autoRunHandled = useRef(false);
  const [ahpInfo, setAhpInfo] = useState(null);
  const [merekList, setMerekList] = useState([]);
  const [weightProfiles, setWeightProfiles] = useState([]);
  const [weightProfileId, setWeightProfileId] = useState('ahp');
  const [loadingInit, setLoadingInit] = useState(true);

  // Filter opsional
  const [maxHarga, setMaxHarga] = useState('');
  const [minRam, setMinRam] = useState('');
  const [minBaterai, setMinBaterai] = useState('');
  const [merek, setMerek] = useState('');

  const [processing, setProcessing] = useState(false);
  const [result, setResult] = useState(null);
  const [requestError, setRequestError] = useState('');
  const { showToast } = useToast();

  useEffect(() => {
    let mounted = true;
    async function load() {
      try {
        const [ahpRes, hpRes] = await Promise.all([
          apiFetch('ahp.php'),
          apiFetch('smartphone.php?aktif_only=1'),
        ]);
        if (!mounted) return;
        if (ahpRes.success) setAhpInfo(ahpRes.data);
        if (hpRes.success) setMerekList(hpRes.data.merek_list || []);
        try {
          const profileRes = await apiFetch('topsis.php?action=weight_profiles');
          if (mounted && profileRes.success) setWeightProfiles(profileRes.data.profiles || []);
        } catch (profileError) {
          if (mounted) showToast(profileError.message || 'Profil bobot gagal dimuat.', 'error');
        }

        if (location.state?.autoRun && !autoRunHandled.current) {
          autoRunHandled.current = true;
          const data = ahpRes.data;
          const ready = data?.status === 'konsisten' && data.cr !== null && data.cr <= 0.1;
          if (!ahpRes.success || !ready) {
            setRequestError('Bobot AHP belum konsisten. Silakan periksa Pembobotan AHP sebelum mencari rekomendasi.');
          } else {
            const criteria = data.kriteria || data.bobot_kriteria || [];
            const criterionId = (kind) => {
              const item = criteria.find((criterion) => {
                const label = `${criterion.nama || ''} ${criterion.satuan || ''}`.toLowerCase();
                if (kind === 'harga') return label.includes('harga') || label.includes('rupiah');
                if (kind === 'ram') return label.includes('ram');
                return label.includes('baterai') || label.includes('mah');
              });
              return item?.kriteria_id || item?.id || null;
            };
            setLoadingInit(false);
            setProcessing(true);
            try {
              const res = await apiFetch('topsis.php', {
                method: 'POST',
                body: JSON.stringify({
                  max_harga: null,
                  min_ram: null,
                  min_baterai: null,
                  merek: null,
                  filter_kriteria_ids: {
                    harga: criterionId('harga'),
                    ram: criterionId('ram'),
                    baterai: criterionId('baterai'),
                  },
                }),
              });
              if (!res.success) {
                const message = res.message || 'Gagal menjalankan perhitungan TOPSIS.';
                setRequestError(message);
                showToast(message, 'error', 5500);
              } else {
                setResult(res.data);
                setRequestError('');
                showToast(res.message || 'Rekomendasi berhasil dihitung.', 'success');
              }
            } catch (err) {
              const message = err?.message || 'Terjadi kesalahan saat menghubungi API TOPSIS.';
              setRequestError(message);
              showToast(message, 'error');
            } finally {
              if (mounted) setProcessing(false);
            }
          }
        }
      } catch (err) {
        if (mounted) showToast(err.message, 'error');
      } finally {
        if (mounted) setLoadingInit(false);
      }
    }
    load();
    return () => {
      mounted = false;
    };
  }, [location.state, showToast]);

  const isAhpReady =
    ahpInfo && ahpInfo.status === 'konsisten' && ahpInfo.cr !== null && ahpInfo.cr <= 0.1;
  const selectedWeightProfile = weightProfiles.find((profile) => profile.id === weightProfileId);
  const canRunTopsis = weightProfileId === 'ahp' ? isAhpReady : Boolean(selectedWeightProfile);
  const displayedWeights = weightProfileId === 'ahp'
    ? (ahpInfo?.bobot_kriteria || [])
    : (ahpInfo?.kriteria || []).map((criterion) => ({
        kriteria_id: criterion.kriteria_id || criterion.id,
        kode: criterion.kode,
        nama: criterion.nama,
        bobot: selectedWeightProfile?.weights?.[criterion.kode],
      })).filter((criterion) => Number.isFinite(Number(criterion.bobot)));

  const filterCriterionId = (kind) => {
    const criteria = ahpInfo?.kriteria || ahpInfo?.bobot_kriteria || [];
    const item = criteria.find((criterion) => {
      const label = `${criterion.nama || ''} ${criterion.satuan || ''}`.toLowerCase();
      if (kind === 'harga') return label.includes('harga') || label.includes('rupiah');
      if (kind === 'ram') return label.includes('ram');
      return label.includes('baterai') || label.includes('mah');
    });
    return item?.kriteria_id || item?.id || null;
  };
  const criterionValue = (row, kind) => {
    const id = filterCriterionId(kind);
    return id ? row?.spesifikasi_ringkas?.[id] : null;
  };

  function handleResetFilter() {
    setMaxHarga('');
    setMinRam('');
    setMinBaterai('');
    setMerek('');
  }

  async function handleProses(e) {
    e.preventDefault();
    setRequestError('');
    if (!canRunTopsis) {
      showToast(weightProfileId === 'ahp'
        ? 'Bobot AHP Anda belum konsisten. Silakan selesaikan pembobotan AHP terlebih dahulu.'
        : 'Profil bobot belum tersedia. Muat ulang halaman lalu coba kembali.', 'error');
      return;
    }

    setProcessing(true);
    try {
      const payload = {
        max_harga: maxHarga !== '' ? Number(maxHarga) : null,
        min_ram: minRam !== '' ? Number(minRam) : null,
        min_baterai: minBaterai !== '' ? Number(minBaterai) : null,
        merek: merek || null,
        profil_bobot: weightProfileId,
        filter_kriteria_ids: { harga: filterCriterionId('harga'), ram: filterCriterionId('ram'), baterai: filterCriterionId('baterai') },
      };
      const res = await apiFetch('topsis.php', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      if (!res.success) {
        const message = res.message || 'Gagal menjalankan perhitungan TOPSIS.';
        setRequestError(message);
        showToast(message, 'error', 5500);
        return;
      }
      setResult(res.data);
      setRequestError('');
      showToast(res.message, 'success');
    } catch (err) {
      const message = err?.message || 'Terjadi kesalahan saat menghubungi API TOPSIS.';
      setRequestError(message);
      showToast(message, 'error');
    } finally {
      setProcessing(false);
    }
  }

  async function handleExportCsv() {
    if (!result?.perhitungan_id) return;
    try {
      await downloadCsv(
        `riwayat.php?action=export_csv&id=${result.perhitungan_id}`,
        `rekomendasi_spk_${result.perhitungan_id}.csv`
      );
      showToast('File CSV hasil ranking berhasil diunduh.', 'success');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  if (loadingInit) {
    return (
      <div className="empty-state">
        <div className="spinner" />
        <p>Memeriksa kesiapan bobot AHP dan daftar smartphone...</p>
      </div>
    );
  }

  const ranking = result?.hasil?.ranking || [];
  const top10 = ranking.slice(0, 10);
  const maxV = top10.length > 0 ? Math.max(...top10.map((r) => r.nilai_v), 0.0001) : 1;

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Cari Rekomendasi Smartphone (Metode TOPSIS)</h2>
          <p>
            Saring kandidat smartphone sesuai kebutuhan Anda, lalu hitung peringkat terbaik
            berdasarkan bobot AHP yang konsisten.
          </p>
        </div>
        {result?.perhitungan_id && (
          <div className="page-actions">
            <Link
              to={`/rekomendasi/${result.perhitungan_id}/langkah`}
              className="btn btn-secondary"
            >
              <FileSpreadsheet size={16} /> Lihat Langkah Perhitungan
            </Link>
            <button type="button" className="btn btn-success" onClick={handleExportCsv}>
              <Download size={16} /> Export CSV
            </button>
          </div>
        )}
      </div>

      {/* Peringatan Blokir jika AHP belum konsisten */}
      {!canRunTopsis && (
        <div className="alert alert-danger">
          <AlertTriangle size={20} style={{ flexShrink: 0, marginTop: 2 }} />
          <div style={{ flex: 1 }}>
            <strong>Proses TOPSIS Diblokir!</strong>{' '}
            {ahpInfo?.status === 'kedaluwarsa'
              ? 'Bobot AHP belum aktif karena matriks direset atau kriteria aktif berubah. Hitung ulang bobot AHP terlebih dahulu.'
              : ahpInfo?.status === 'tidak_konsisten'
              ? 'Nilai Consistency Ratio (CR) Anda melebihi 0.10 (Tidak Konsisten).'
              : 'Anda belum menghitung dan menyimpan bobot prioritas AHP.'}{' '}
            Silakan selesaikan pembobotan AHP hingga status <strong>KONSISTEN (CR ≤ 0.10)</strong>{' '}
            terlebih dahulu.
          </div>
          <Link to="/ahp" className="btn btn-sm btn-primary">
            <Scale size={14} /> Buka Pembobotan AHP
          </Link>
        </div>
      )}

      {/* Ringkasan Bobot Aktif */}
      {displayedWeights.length > 0 && (
        <div className="card">
          <div className="card-header">
            <h3>
              <Scale size={16} /> {weightProfileId === 'ahp'
                ? `Bobot AHP Aktif Anda (CR = ${formatNumber(ahpInfo.cr, 6)})`
                : `Profil Bobot: ${selectedWeightProfile?.label} (Bobot Langsung)`}
            </h3>
            <Link to="/ahp" className="btn btn-xs btn-secondary">
              Ubah Bobot AHP
            </Link>
          </div>
          <div className="card-body" style={{ padding: '14px 20px' }}>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10 }}>
              {displayedWeights.map((b) => (
                <span key={b.kriteria_id} className="badge badge-blue" style={{ padding: '6px 11px' }}>
                  {b.kode} {b.nama}: <strong>{formatNumber(b.bobot, 4)}</strong> (
                  {((b.bobot || 0) * 100).toFixed(1)}%)
                </span>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* Form Filter Opsional */}
      <form onSubmit={handleProses}>
        <div className="card">
          <div className="card-header">
              <h3>
                <Filter size={17} /> Profil Bobot &amp; Filter Spesifikasi Kandidat (Opsional)
              </h3>
            <button type="button" className="btn btn-xs btn-secondary" onClick={handleResetFilter}>
              <RotateCcw size={13} /> Kosongkan Filter (Semua 50 HP)
            </button>
          </div>
          <div className="card-body">
            <div className="form-group" style={{ maxWidth: 360, marginBottom: 18 }}>
              <label>Profil Bobot untuk Perhitungan</label>
              <select
                className="form-control"
                value={weightProfileId}
                onChange={(e) => {
                  setWeightProfileId(e.target.value);
                  setResult(null);
                  setRequestError('');
                }}
              >
                <option value="ahp">Bobot AHP Aktif</option>
                {weightProfiles.map((profile) => (
                  <option key={profile.id} value={profile.id}>{profile.label}</option>
                ))}
              </select>
              <span className="form-hint">Profil skenario memakai bobot tetap dan tidak mengubah matriks AHP Anda.</span>
            </div>
            <div className="grid-4">
              <div className="form-group" style={{ marginBottom: 0 }}>
                <label>Anggaran Maksimum (Rp)</label>
                <input
                  type="number"
                  className="form-control"
                  placeholder="Contoh: 10000000"
                  min="0"
                  step="100000"
                  value={maxHarga}
                  onChange={(e) => setMaxHarga(e.target.value)}
                />
                <span className="form-hint">Kosongkan jika tanpa batas harga</span>
              </div>

              <div className="form-group" style={{ marginBottom: 0 }}>
                <label>RAM Minimum (GB)</label>
                <select
                  className="form-control"
                  value={minRam}
                  onChange={(e) => setMinRam(e.target.value)}
                >
                  <option value="">Semua RAM</option>
                  <option value="4">Minimal 4 GB</option>
                  <option value="6">Minimal 6 GB</option>
                  <option value="8">Minimal 8 GB</option>
                  <option value="12">Minimal 12 GB</option>
                  <option value="16">Minimal 16 GB</option>
                </select>
              </div>

              <div className="form-group" style={{ marginBottom: 0 }}>
                <label>Baterai Minimum (mAh)</label>
                <input
                  type="number"
                  className="form-control"
                  placeholder="Contoh: 4000"
                  min="0"
                  step="100"
                  value={minBaterai}
                  onChange={(e) => setMinBaterai(e.target.value)}
                />
              </div>

              <div className="form-group" style={{ marginBottom: 0 }}>
                <label>Merek Smartphone</label>
                <select
                  className="form-control"
                  value={merek}
                  onChange={(e) => setMerek(e.target.value)}
                >
                  <option value="">Semua Merek</option>
                  {merekList.map((m) => (
                    <option key={m} value={m}>
                      {m}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <div style={{ marginTop: 18, display: 'flex', justifyContent: 'flex-end' }}>
              <button
                type="submit"
                className="btn btn-primary"
                disabled={!canRunTopsis || processing}
              >
                <Sparkles size={16} />
                {processing ? 'Menghitung TOPSIS...' : 'Proses Rekomendasi TOPSIS'}
              </button>
            </div>
          </div>
        </div>
      </form>

      {requestError && (
        <div className="alert alert-danger" role="alert" aria-live="polite" style={{ marginTop: 16 }}>
          <AlertTriangle size={20} style={{ flexShrink: 0, marginTop: 2 }} />
          <div>{requestError}</div>
        </div>
      )}

      {result && ranking.length === 0 && (
        <div className="empty-state" role="status" aria-live="polite">
          <p>Belum ada hasil rekomendasi. Periksa kembali data alternatif dan filter, lalu jalankan TOPSIS lagi.</p>
        </div>
      )}

      {/* Hasil Rekomendasi TOPSIS */}
      {result && ranking.length > 0 && (
        <>
          {/* Highlight Peringkat #1 */}
          <div className="alert alert-success" style={{ alignItems: 'center' }}>
            <Award size={26} style={{ flexShrink: 0 }} />
            <div style={{ flex: 1 }}>
              <div style={{ fontSize: 12.5, textTransform: 'uppercase', letterSpacing: '0.04em' }}>
                Rekomendasi Terbaik (Peringkat #1 dari {ranking.length} Kandidat)
              </div>
              <div style={{ fontSize: 18, fontWeight: 700, marginTop: 2 }}>
                {ranking[0].kode} ({ranking[0].merek} {ranking[0].model})
              </div>
              <div style={{ fontSize: 13, marginTop: 2 }}>
                Chipset: <strong>{ranking[0].chipset}</strong> • Harga:{' '}
                <strong>{formatRupiah(criterionValue(ranking[0], 'harga'))}</strong> • Nilai
                Preferensi V = <strong>{formatNumber(ranking[0].nilai_v, 6)}</strong>
              </div>
            </div>
            <Link
              to={`/rekomendasi/${result.perhitungan_id}/langkah`}
              className="btn btn-sm btn-primary"
            >
              <FileSpreadsheet size={15} /> Detail Langkah (X→V)
            </Link>
          </div>

          {/* Grafik Top 10 */}
          <div className="card">
            <div className="card-header">
              <h3>
                <BarChart3 size={17} /> Grafik Top {top10.length} Nilai Preferensi (V)
              </h3>
              <span style={{ fontSize: 12.5, color: '#64748b' }}>
                Semakin mendekati 1.000000, semakin dekat dengan solusi ideal positif
              </span>
            </div>
            <div className="card-body">
              <div className="bar-chart">
                {top10.map((item) => (
                  <div className="bar-row" key={item.alternatif_id}>
                    <div className="bar-label" title={`${item.kode} (${item.model})`}>
                      <strong>#{item.peringkat}</strong> {item.kode} {item.model}
                    </div>
                    <div className="bar-track">
                      <div
                        className={`bar-fill ${item.peringkat === 1 ? 'rank-1' : ''}`}
                        style={{ width: `${Math.max(4, (item.nilai_v / maxV) * 100)}%` }}
                      />
                    </div>
                    <div className="bar-value">{formatNumber(item.nilai_v, 6)}</div>
                  </div>
                ))}
              </div>
            </div>
          </div>

          {/* Tabel Peringkat Lengkap */}
          <div className="card">
            <div className="card-header">
              <h3>Tabel Peringkat Lengkap ({ranking.length} Kandidat)</h3>
              <div className="page-actions">
                <Link
                  to={`/rekomendasi/${result.perhitungan_id}/langkah`}
                  className="btn btn-sm btn-secondary"
                >
                  <FileSpreadsheet size={14} /> Langkah Perhitungan
                </Link>
                <button type="button" className="btn btn-sm btn-success" onClick={handleExportCsv}>
                  <Download size={14} /> Export CSV
                </button>
              </div>
            </div>
            <div className="card-body" style={{ padding: 0 }}>
              <div className="table-wrap">
                <table className="data-table">
                  <thead>
                    <tr>
                      <th className="center">Rank</th>
                      <th>Kode</th>
                      <th>Smartphone</th>
                      <th>Chipset</th>
                      <th className="num">Harga</th>
                      <th className="num">RAM</th>
                      <th className="num">Baterai</th>
                      <th className="num">D+</th>
                      <th className="num">D-</th>
                      <th className="num">Nilai V</th>
                    </tr>
                  </thead>
                  <tbody>
                    {ranking.map((r) => (
                      <tr key={r.alternatif_id} className={r.peringkat === 1 ? 'row-highlight' : ''}>
                        <td className="center">
                          <span
                            className={`badge ${
                              r.peringkat === 1
                                ? 'badge-green'
                                : r.peringkat <= 3
                                ? 'badge-blue'
                                : 'badge-gray'
                            }`}
                          >
                            #{r.peringkat}
                          </span>
                        </td>
                        <td>
                          <strong>{r.kode}</strong>
                        </td>
                        <td>
                          <strong>{r.model}</strong>
                          <div style={{ fontSize: 12, color: '#64748b' }}>
                            {r.merek} ({r.tahun_rilis})
                          </div>
                        </td>
                        <td>{r.chipset}</td>
                        <td className="num">{formatRupiah(criterionValue(r, 'harga'))}</td>
                        <td className="num">
                          {criterionValue(r, 'ram') ? `${criterionValue(r, 'ram')} GB` : '-'}
                        </td>
                        <td className="num">
                          {criterionValue(r, 'baterai') ? `${criterionValue(r, 'baterai')} mAh` : '-'}
                        </td>
                        <td className="num">{formatNumber(r.d_plus, 6)}</td>
                        <td className="num">{formatNumber(r.d_minus, 6)}</td>
                        <td className="num">
                          <strong style={{ color: r.peringkat === 1 ? '#059669' : '#0f172a' }}>
                            {formatNumber(r.nilai_v, 6)}
                          </strong>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </>
      )}
    </div>
  );
}
