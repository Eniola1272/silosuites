// Local outline icons. Labels and property facts remain in the page content.
const paths={
 microwave:'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M6 8h9v8H6zM18 9h.01M18 13h.01M6 19v2m12-2v2"/>',
 fridge:'<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M6 10h12M9 5v2m0 6v3"/>',
 stove:'<rect x="3" y="8" width="18" height="12" rx="2"/><path d="M7 3v3m5-3v3m5-3v3M6 12h12v5H6zM6 20v2m12-2v2"/>',
 coffee:'<path d="M4 8h12v7a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8Zm12 1h2a3 3 0 0 1 0 6h-2M2 22h18M7 2v3m4-3v3"/>',
 toaster:'<path d="M5 8V6a3 3 0 0 1 3-3h5a3 3 0 0 1 3 3v2M3 8h16v12H3zM7 11h8m4 2h2v4M6 20v2m10-2v2"/>',
 dining:'<path d="M4 2v7a3 3 0 0 0 6 0V2M7 2v20M20 22V2c-4 2-5 7-5 11h5"/>',
 wifi:'<path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0m-11 4a6 6 0 0 1 8 0m-4 4h.01"/>',
 air:'<path d="M12 2v20M3.3 7l17.4 10M3.3 17 20.7 7M9 4l3 3 3-3M9 20l3-3 3 3M3 10l4-1-1-4m12 14-1-4 4-1M3 14l4 1-1 4M18 5l-1 4 4 1"/>',
 parking:'<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/>',
 ev:'<path d="M4 22V4a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v18M2 22h15M7 6h5v5H7zM15 8h2l3 3v7a1 1 0 0 0 2 0V9l-3-3"/>',
 fire:'<path d="M13 2c1 6-5 6-4 11-2-1-3-3-3-3-6 10 8 16 12 7 2-5-2-8-2-8 0 4-4 4-3-7Z"/>',
 grill:'<path d="M3 10h18a9 9 0 0 1-18 0Zm4 8-2 4m12-4 2 4M8 3v3m4-4v4m4-3v3"/>',
 dryer:'<path d="M4 7a5 5 0 0 1 5-5h5v10H9a5 5 0 0 1-5-5Zm10-4 7 1v6l-7 1M9 12l1 7h4l-2-7M12 19v3"/>',
 shower:'<path d="M4 22V6a4 4 0 0 1 8 0v1M8 10a4 4 0 0 1 8 0H8Zm1 4v1m3-1v1m3-1v1m-6 3v1m3-1v1m3-1v1"/>',
 bed:'<path d="M3 18V5m18 13V9H3m0 5h18M6 9V6h5v3m2 0V6h5v3M3 18v3m18-3v3"/>',
 calendar:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 11h18"/>',
 guests:'<circle cx="9" cy="7" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m1-17a3 3 0 0 1 0 6m2 4a5 5 0 0 1 3 4v3"/>',
 chevron:'<path d="m8 5 7 7-7 7"/>',
 arrow:'<path d="M4 12h16m-6-6 6 6-6 6"/>'
};
export const propertyIcon=name=>`<svg class="property-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">${paths[name]||paths.bed}</svg>`;
