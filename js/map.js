import { setOptions, importLibrary } from '@googlemaps/js-api-loader';

const METERS_PER_DEGREE_LAT = 111320.0;
const GRID_SIZE_METERS = 300.0;
const CENTER_LAT_REF = 39.29;

let map = null;
let infoWindow = null;
let userMarker = null;
let gridRectangle = null;
let poiMarkers = [];
let messageMarkers = [];
let mapsLib = null;
let markerLib = null;
let lastFailedPoiKey = null;

function showMapError(message) {
  const el = document.getElementById('mapsError');
  if (!el) return;
  if (!message) {
    el.hidden = true;
    el.textContent = '';
    return;
  }
  el.textContent = message;
  el.hidden = false;
}

function getGridBounds(lat, lng) {
  const metersPerDegLon = METERS_PER_DEGREE_LAT * Math.cos((CENTER_LAT_REF * Math.PI) / 180);
  const gridX = Math.floor((lng * metersPerDegLon) / GRID_SIZE_METERS);
  const gridY = Math.floor((lat * METERS_PER_DEGREE_LAT) / GRID_SIZE_METERS);

  const south = (gridY * GRID_SIZE_METERS) / METERS_PER_DEGREE_LAT;
  const north = ((gridY + 1) * GRID_SIZE_METERS) / METERS_PER_DEGREE_LAT;
  const west = (gridX * GRID_SIZE_METERS) / metersPerDegLon;
  const east = ((gridX + 1) * GRID_SIZE_METERS) / metersPerDegLon;

  return { north, south, east, west };
}

function createInfoNode(titleText, subtitleText, bodyText, linkUrl) {
  const wrap = document.createElement('div');
  wrap.style.color = '#111';
  wrap.style.maxWidth = '240px';
  wrap.style.fontFamily = 'system-ui, sans-serif';

  const title = document.createElement('strong');
  title.textContent = titleText;
  wrap.appendChild(title);

  if (subtitleText) {
    const sub = document.createElement('div');
    sub.style.fontSize = '0.8rem';
    sub.style.color = '#555';
    sub.style.marginTop = '2px';
    sub.textContent = subtitleText;
    wrap.appendChild(sub);
  }

  if (bodyText) {
    const body = document.createElement('div');
    body.style.fontSize = '0.85rem';
    body.style.marginTop = '4px';
    body.textContent = bodyText;
    wrap.appendChild(body);
  }

  if (linkUrl && /^https:\/\/(www\.)?(google\.com\/maps|maps\.google\.com)/.test(linkUrl)) {
    const a = document.createElement('a');
    a.href = linkUrl;
    a.target = '_blank';
    a.rel = 'noopener noreferrer';
    a.textContent = 'Open in Google Maps';
    a.style.display = 'inline-block';
    a.style.marginTop = '6px';
    a.style.fontSize = '0.8rem';
    a.style.color = '#1a73e8';
    wrap.appendChild(a);
  }

  return wrap;
}

export async function initLiveMap(center) {
  const container = document.getElementById('map');
  if (!container) return false;

  window.gm_authFailure = () => {
    showMapError('Google Maps authentication failed (gm_authFailure). Check your API key restrictions and enabled services.');
  };

  if (map) {
    updateUserPosition(center);
    return true;
  }

  let config;
  try {
    const res = await fetch('api/maps_config.php');
    config = res.ok ? await res.json() : null;
  } catch {
    config = null;
  }

  const apiKey = config?.apiKey || '';
  const mapId = config?.mapId || 'DEMO_MAP_ID';

  if (!apiKey) {
    showMapError('Google Maps is not configured (missing GOOGLE_MAPS_CLIENT_KEY in .env).');
    return false;
  }

  try {
    setOptions({
      key: apiKey,
      v: 'weekly',
      language: 'en',
      region: 'US',
    });

    mapsLib = await importLibrary('maps');
    markerLib = await importLibrary('marker');

    const { Map, InfoWindow, Rectangle } = mapsLib;
    map = new Map(container, {
      center,
      zoom: 15,
      mapId,
      internalUsageAttributionIds: ['gmp_git_agentskills_v1'],
      gestureHandling: 'greedy',
      disableDefaultUI: true,
      zoomControl: true,
      clickableIcons: false,
    });

    infoWindow = new InfoWindow();
    gridRectangle = new Rectangle({
      map,
      bounds: getGridBounds(center.lat, center.lng),
      strokeColor: '#ff00aa',
      strokeOpacity: 0.85,
      strokeWeight: 2,
      fillColor: '#ff00aa',
      fillOpacity: 0.08,
      clickable: false,
    });

    updateUserPosition(center);
    showMapError(null);
    return true;
  } catch (err) {
    showMapError(`Failed to initialize Google Maps: ${err?.message || 'Unknown error'}`);
    return false;
  }
}

export function updateUserPosition(center) {
  if (!map || !markerLib) return;
  const { AdvancedMarkerElement, PinElement } = markerLib;

  if (!userMarker) {
    const pin = new PinElement({
      background: '#ff00aa',
      borderColor: '#ffffff',
      glyphColor: '#ffffff',
      glyphText: '★',
    });
    userMarker = new AdvancedMarkerElement({
      map,
      position: center,
      title: 'Your Current Location',
      content: pin,
    });
    userMarker.addListener('click', () => {
      infoWindow.setContent(
        createInfoNode(
          'You are here',
          `${center.lat.toFixed(5)}, ${center.lng.toFixed(5)}`,
          'Active 300m × 300m civic grid cell'
        )
      );
      infoWindow.open({ anchor: userMarker, map });
    });
  } else {
    userMarker.position = center;
  }

  if (gridRectangle) {
    gridRectangle.setBounds(getGridBounds(center.lat, center.lng));
  }
  map.panTo(center);
}

export function getMapCenter(fallbackCenter) {
  if (!map) return fallbackCenter;
  const c = map.getCenter();
  return c ? { lat: c.lat(), lng: c.lng() } : fallbackCenter;
}

export function renderMessageMarkers(messages) {
  messageMarkers.forEach(m => { m.map = null; });
  messageMarkers = [];

  if (!map || !markerLib || !Array.isArray(messages)) return;
  const { AdvancedMarkerElement, PinElement } = markerLib;

  messages.forEach(msg => {
    const lat = Number(msg.latitude);
    const lng = Number(msg.longitude);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

    const pin = new PinElement({
      background: '#ffb703',
      borderColor: '#7a5200',
      glyphColor: '#111111',
      glyphText: 'M',
    });
    const marker = new AdvancedMarkerElement({
      map,
      position: { lat, lng },
      title: msg.username || 'anon',
      content: pin,
    });
    marker.addListener('click', () => {
      const expires = msg.expires_at ? new Date(msg.expires_at).toLocaleTimeString() : '—';
      infoWindow.setContent(
        createInfoNode(
          msg.username || 'anon',
          `Expires ${expires}`,
          msg.content || ''
        )
      );
      infoWindow.open({ anchor: marker, map });
    });
    messageMarkers.push(marker);
  });
}

export async function refreshNearbyPois(center, category = 'all', { force = false } = {}) {
  const listEl = document.getElementById('poiList');
  const reqKey = `${center.lat.toFixed(4)},${center.lng.toFixed(4)},${category}`;

  if (!force && lastFailedPoiKey === reqKey) {
    return;
  }

  if (listEl) {
    listEl.textContent = 'Loading nearby POIs...';
  }

  try {
    const res = await fetch('api/nearby_pois.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        lat: center.lat,
        lng: center.lng,
        radiusMeters: 500,
        category,
      }),
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || data?.status !== 'success') {
      const errMsg = data?.error || `Places API error (HTTP ${res.status})`;
      if ([400, 403, 429].includes(res.status)) {
        lastFailedPoiKey = reqKey;
      }
      showMapError(`Nearby POIs unavailable: ${errMsg}`);
      if (listEl) listEl.textContent = 'Could not load POIs.';
      return;
    }

    lastFailedPoiKey = null;
    showMapError(null);
    const pois = data.pois || [];
    renderPoiMarkers(pois);
    renderPoiList(pois);
  } catch (err) {
    showMapError(`Network error loading POIs: ${err?.message || 'Offline'}`);
    if (listEl) listEl.textContent = 'Offline — POIs unavailable.';
  }
}

function renderPoiMarkers(pois) {
  poiMarkers.forEach(m => { m.map = null; });
  poiMarkers = [];

  if (!map || !markerLib) return;
  const { AdvancedMarkerElement, PinElement } = markerLib;

  pois.forEach(poi => {
    const pin = new PinElement({
      background: '#00b4d8',
      borderColor: '#023e8a',
      glyphColor: '#ffffff',
      glyphText: 'P',
    });
    const marker = new AdvancedMarkerElement({
      map,
      position: { lat: poi.lat, lng: poi.lng },
      title: poi.name,
      content: pin,
    });
    marker.addListener('click', () => {
      infoWindow.setContent(
        createInfoNode(poi.name, poi.type, poi.address, poi.googleMapsUri)
      );
      infoWindow.open({ anchor: marker, map });
    });
    poiMarkers.push(marker);
  });
}

function renderPoiList(pois) {
  const listEl = document.getElementById('poiList');
  if (!listEl) return;
  listEl.textContent = '';

  if (!pois.length) {
    listEl.textContent = 'No POIs found within 500m for this filter.';
    return;
  }

  pois.forEach((poi, idx) => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'poi-item';

    const title = document.createElement('span');
    title.className = 'poi-item-name';
    title.textContent = poi.name;

    const meta = document.createElement('span');
    meta.className = 'poi-item-meta';
    meta.textContent = poi.address ? `${poi.type} · ${poi.address}` : poi.type;

    btn.appendChild(title);
    btn.appendChild(meta);

    btn.addEventListener('click', () => {
      if (map && poiMarkers[idx]) {
        map.panTo({ lat: poi.lat, lng: poi.lng });
        infoWindow.setContent(
          createInfoNode(poi.name, poi.type, poi.address, poi.googleMapsUri)
        );
        infoWindow.open({ anchor: poiMarkers[idx], map });
      }
    });
    listEl.appendChild(btn);
  });
}
