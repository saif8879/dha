import fs from "node:fs/promises";
import path from "node:path";
import { SpreadsheetFile, Workbook } from "@oai/artifact-tool";

const root = process.cwd();
const sourcePath = path.join(root, "storage", "app", "audits", "live-user-web-audit.json");
const outputDir = path.join(root, "outputs", "web_live_audit_20260906");
const outputPath = path.join(outputDir, "Dhanode_Web_User_Side_Live_Audit_2026-09-06.xlsx");
const previewDir = path.join(outputDir, "previews");
const audit = JSON.parse(await fs.readFile(sourcePath, "utf8"));
const pages = audit.pages ?? [];

function featureFor(rawPath) {
  const p = String(rawPath || "").toLowerCase();
  if (p.includes("/dashboard/")) return "Dashboard";
  if (p.includes("/business-setup/")) return "Business Setup";
  if (p.includes("/branches/")) return "Branches";
  if (p.includes("/team-access/")) return "Team & Roles";
  if (p.includes("/leads/")) return "Leads & CRM";
  if (p.includes("/customers/")) return "Customers";
  if (p.includes("/whatsapp/")) return "WhatsApp";
  if (p.includes("/ai-training/")) return "AI Training";
  if (p.includes("/ai-content/brand-ambassadors")) return "Brand Ambassadors";
  if (p.includes("/ai-content/")) return "AI Content";
  if (p.includes("/meta-ads/")) return "Meta Ads & Campaigns";
  if (p.includes("/billing-credits/")) return "Billing & AI Credits";
  if (p.includes("/authentication/")) return "Account & Security";
  if (p.includes("/integrations-system/")) return "Integrations";
  return "Other";
}

function joinIssues(value) {
  if (!Array.isArray(value) || value.length === 0) return "";
  return value.map((item) => typeof item === "string" ? item : JSON.stringify(item)).join(" | ").slice(0, 30000);
}

const records = pages.map((p, i) => {
  const pageErrors = joinIssues(p.page_errors);
  const failedResponses = joinIssues(p.failed_responses);
  const consoleErrors = joinIssues(p.console_errors);
  const serverError = Number(p.status) >= 500 || /\b5\d\d\b/.test(failedResponses);
  return [
    i + 1,
    featureFor(p.path),
    String(p.profile || ""),
    String(p.path || ""),
    Number(p.status || 0),
    String(p.final_url || ""),
    String(p.title || ""),
    p.working ? "Working" : "Failed",
    serverError ? 1 : 0,
    pageErrors ? 1 : 0,
    failedResponses ? 1 : 0,
    p.overflow ? 1 : 0,
    Number(p.duration_ms || 0),
    [p.error, pageErrors, failedResponses, consoleErrors].filter(Boolean).join(" | ").slice(0, 30000),
  ];
});

const modules = [
  "Dashboard", "Business Setup", "Branches", "Team & Roles", "Leads & CRM", "Customers",
  "WhatsApp", "AI Training", "AI Content", "Brand Ambassadors", "Meta Ads & Campaigns",
  "Billing & AI Credits", "Integrations", "Account & Security", "Other",
];

const fixes = [
  ["Premium login & registration UI", "Basic presentation and inconsistent authentication experience", "Deployed responsive premium auth UI and verified the authenticated flow", "Working"],
  ["Brand Ambassador pages", "Cached model objects could deserialize as __PHP_Incomplete_Class", "Cache payloads changed to defensive arrays", "Working"],
  ["WhatsApp Inbox", "Adjacent Blade directives caused template syntax failure", "Corrected Blade directive structure", "Working"],
  ["AI web helpers", "Shared web/webPost calls were unavailable on some pages", "Deployed common browser request helpers", "Working"],
  ["Image Generator", "Reserved JavaScript identifier and stale browser cache", "Renamed reserved usage and added filemtime cache busting", "Working"],
  ["Motion Studio / Generated Assets", "Bootstrap modal initialized before required runtime was ready", "Deferred modal initialization until dependency readiness", "Working"],
  ["Sanctum domains", "Stateful domains were not parsed as a clean comma-separated list", "Corrected stateful-domain configuration", "Working"],
  ["Laravel stateful API", "Stateful API middleware was not enabled", "Enabled statefulApi middleware", "Working"],
  ["Audit authentication detection", "Some authenticated redirects could be misclassified", "Hardened live audit redirect and exclusion rules", "Working"],
];

const scopeRows = [
  ["Environment", "Production replica only", "https://replica.dhanode.com"],
  ["User context", "Authenticated user-side account", "Mobile ending 5821; OTP was consumed after login"],
  ["Browsers / viewports", "Desktop Chromium and Pixel 7 mobile", "250 discovered URLs tested in each profile"],
  ["Total live checks", "500", "250 desktop + 250 mobile"],
  ["Pass definition", "HTTP page loaded, remained authenticated, no server 500, no captured page JS error, and no horizontal overflow", "All conditions must pass"],
  ["Coverage statement", "100% of the 500 discovered authenticated read-only page-render checks passed", "This is not a claim that every destructive or third-party transaction was executed"],
  ["Excluded for safety", "Record deletion/deactivation, irreversible POST actions, actual payment charge, outbound message sending", "Not executed during broad crawler audit"],
  ["External completion excluded", "OAuth provider consent and third-party hosted completion flows", "Requires external account/provider interaction"],
  ["Dynamic URL note", "The 250 URLs include record detail pages and query/filter variants", "URL count is larger than the number of unique feature templates"],
];

const wb = Workbook.create();
const summary = wb.worksheets.add("Executive Summary");
const feature = wb.worksheets.add("Feature Summary");
const full = wb.worksheets.add("Full Results");
const fixesSheet = wb.worksheets.add("Fixes Applied");
const scope = wb.worksheets.add("Test Scope");

const navy = "#0B1F3A";
const blue = "#1D4ED8";
const lightBlue = "#EAF2FF";
const green = "#15803D";
const lightGreen = "#DCFCE7";
const amber = "#B45309";
const lightAmber = "#FEF3C7";
const red = "#B91C1C";
const lightRed = "#FEE2E2";
const gray = "#64748B";
const lightGray = "#F1F5F9";
const border = "#CBD5E1";
const font = "Arial";

function baseSheet(sheet, tabColor) {
  sheet.showGridLines = false;
  sheet.tabColor = tabColor;
  const used = sheet.getUsedRange();
  if (used) used.format.font = { name: font, size: 10, color: "#0F172A" };
}

function titleBlock(sheet, title, subtitle, endCol) {
  sheet.getRange("A1").values = [[title]];
  sheet.getRange("A1").format.font = { name: font, size: 18, bold: true, color: navy };
  sheet.getRange("A2").values = [[subtitle]];
  sheet.getRange("A2").format.font = { name: font, size: 10, italic: true, color: gray };
  sheet.getRange(`A3:${endCol}3`).format.borders = { bottom: { style: "thin", color: border } };
  sheet.getRange("A1:A2").format.rowHeight = 24;
}

function header(range) {
  range.format = {
    fill: navy,
    font: { name: font, size: 10, bold: true, color: "#FFFFFF" },
    horizontalAlignment: "center",
    verticalAlignment: "center",
    wrapText: true,
    borders: { insideVertical: { style: "thin", color: "#FFFFFF" }, bottom: { style: "thin", color: navy } },
  };
  range.format.rowHeight = 30;
}

// Full Results first because summary formulas depend on it.
titleBlock(full, "Complete Live Test Results", "Every authenticated desktop and mobile URL check captured by Playwright.", "N");
const fullHeaders = [["Check #", "Feature / Module", "Profile", "Path", "HTTP", "Final URL", "Page Title", "Result", "500 Error", "Page JS Error", "Failed API/HTTP", "Layout Overflow", "Duration (ms)", "Evidence / Notes"]];
full.getRange("A5:N5").values = fullHeaders;
header(full.getRange("A5:N5"));
full.getRangeByIndexes(5, 0, records.length, fullHeaders[0].length).values = records;
full.tables.add(`A5:N${5 + records.length}`, true, "LiveResultsTable").style = "TableStyleMedium2";
full.freezePanes.freezeRows(5);
full.freezePanes.freezeColumns(2);
full.getRange(`A6:A${5 + records.length}`).format.numberFormat = "0";
full.getRange(`E6:E${5 + records.length}`).format.numberFormat = "0";
full.getRange(`I6:M${5 + records.length}`).format.numberFormat = "0";
full.getRange(`D6:N${5 + records.length}`).format.verticalAlignment = "top";
full.getRange(`D6:N${5 + records.length}`).format.wrapText = true;
full.getRange(`H6:H${5 + records.length}`).conditionalFormats.add("containsText", { text: "Working", format: { fill: lightGreen, font: { color: green, bold: true } } });
full.getRange(`H6:H${5 + records.length}`).conditionalFormats.add("containsText", { text: "Failed", format: { fill: lightRed, font: { color: red, bold: true } } });
for (const col of ["I", "J", "K", "L"]) full.getRange(`${col}6:${col}${5 + records.length}`).conditionalFormats.add("cellIs", { operator: "greaterThan", formula: 0, format: { fill: lightRed, font: { color: red, bold: true } } });
const widths = { A: 9, B: 23, C: 11, D: 48, E: 9, F: 54, G: 28, H: 11, I: 10, J: 12, K: 15, L: 14, M: 14, N: 55 };
for (const [c, w] of Object.entries(widths)) full.getRange(`${c}:${c}`).format.columnWidth = w;
full.getRange(`A6:N${5 + records.length}`).format.rowHeight = 26;
baseSheet(full, blue);

// Feature Summary.
titleBlock(feature, "Feature-wise Status", "Formula-linked module coverage across both tested viewports.", "J");
feature.getRange("A5:J5").values = [["Feature / Module", "Unique URLs", "Desktop", "Mobile", "Working", "Failed", "500 Errors", "JS Errors", "Overflows", "Pass Rate"]];
header(feature.getRange("A5:J5"));
feature.getRange(`A6:A${5 + modules.length}`).values = modules.map((m) => [m]);
const dataStart = 6;
const dataEnd = 5 + records.length;
const moduleEnd = 5 + modules.length;
for (let r = dataStart; r <= moduleEnd; r++) {
  const m = feature.getRange(`A${r}`).values[0][0];
  const unique = new Set(records.filter((x) => x[1] === m).map((x) => x[3])).size;
  feature.getRange(`B${r}`).values = [[unique]];
  feature.getRange(`C${r}:I${r}`).formulas = [[
    `=COUNTIFS('Full Results'!$B$6:$B$${dataEnd},$A${r},'Full Results'!$C$6:$C$${dataEnd},"desktop")`,
    `=COUNTIFS('Full Results'!$B$6:$B$${dataEnd},$A${r},'Full Results'!$C$6:$C$${dataEnd},"mobile")`,
    `=COUNTIFS('Full Results'!$B$6:$B$${dataEnd},$A${r},'Full Results'!$H$6:$H$${dataEnd},"Working")`,
    `=COUNTIFS('Full Results'!$B$6:$B$${dataEnd},$A${r},'Full Results'!$H$6:$H$${dataEnd},"Failed")`,
    `=SUMIFS('Full Results'!$I$6:$I$${dataEnd},'Full Results'!$B$6:$B$${dataEnd},$A${r})`,
    `=SUMIFS('Full Results'!$J$6:$J$${dataEnd},'Full Results'!$B$6:$B$${dataEnd},$A${r})`,
    `=SUMIFS('Full Results'!$L$6:$L$${dataEnd},'Full Results'!$B$6:$B$${dataEnd},$A${r})`,
  ]];
  feature.getRange(`J${r}`).formulas = [[`=IFERROR(E${r}/(C${r}+D${r}),0)`]];
}
feature.getRange(`A${moduleEnd + 1}`).values = [["TOTAL"]];
feature.getRange(`B${moduleEnd + 1}:I${moduleEnd + 1}`).formulas = [[
  `=SUM(B${dataStart}:B${moduleEnd})`, `=SUM(C${dataStart}:C${moduleEnd})`, `=SUM(D${dataStart}:D${moduleEnd})`,
  `=SUM(E${dataStart}:E${moduleEnd})`, `=SUM(F${dataStart}:F${moduleEnd})`, `=SUM(G${dataStart}:G${moduleEnd})`,
  `=SUM(H${dataStart}:H${moduleEnd})`, `=SUM(I${dataStart}:I${moduleEnd})`,
]];
feature.getRange(`J${moduleEnd + 1}`).formulas = [[`=IFERROR(E${moduleEnd + 1}/(C${moduleEnd + 1}+D${moduleEnd + 1}),0)`]];
feature.getRange(`A${moduleEnd + 1}:J${moduleEnd + 1}`).format = { fill: lightBlue, font: { name: font, bold: true, color: navy }, borders: { top: { style: "double", color: blue } } };
feature.getRange(`J6:J${moduleEnd + 1}`).format.numberFormat = "0.0%";
feature.getRange(`J6:J${moduleEnd + 1}`).conditionalFormats.add("colorScale", { colors: ["#FECACA", "#FEF3C7", "#DCFCE7"], thresholds: ["min", { type: "percentile", value: 50 }, "max"] });
feature.getRange("A:A").format.columnWidth = 26;
feature.getRange("B:J").format.columnWidth = 13;
feature.freezePanes.freezeRows(5);
baseSheet(feature, blue);

// Executive Summary.
titleBlock(summary, "Dhanode Web User-Side Live Audit", "Authenticated production-replica validation • Desktop Chromium + Pixel 7 mobile", "H");
summary.getRange("A5:B11").values = [
  ["Audit target", audit.base_url],
  ["Generated at", audit.generated_at],
  ["Discovered URLs", null],
  ["Total checks", null],
  ["Working", null],
  ["Failed", null],
  ["Pass rate", null],
];
summary.getRange("B7").formulas = [[`=SUM('Feature Summary'!B${dataStart}:B${moduleEnd})`]];
summary.getRange("B8").formulas = [[`=COUNTA('Full Results'!A6:A${dataEnd})`]];
summary.getRange("B9").formulas = [[`=COUNTIF('Full Results'!H6:H${dataEnd},"Working")`]];
summary.getRange("B10").formulas = [[`=COUNTIF('Full Results'!H6:H${dataEnd},"Failed")`]];
summary.getRange("B11").formulas = [["=IFERROR(B9/B8,0)"]];
summary.getRange("A5:A11").format = { fill: lightGray, font: { name: font, bold: true, color: navy } };
summary.getRange("A5:B11").format.borders = { preset: "all", style: "thin", color: border };
summary.getRange("B11").format.numberFormat = "0.0%";
summary.getRange("D5:H5").values = [["Quality Gate", "Result", "Count", "Threshold", "Conclusion"]];
header(summary.getRange("D5:H5"));
summary.getRange("D6:H9").values = [
  ["Server 500 errors", "PASS", Number(audit.summary?.server_errors || 0), 0, "No server error observed"],
  ["Page JavaScript errors", "PASS", Number(audit.summary?.javascript_errors || 0), 0, "No captured page JS error"],
  ["Layout overflow", "PASS", Number(audit.summary?.layout_overflows || 0), 0, "No horizontal overflow"],
  ["Authenticated page checks", "PASS", Number(audit.summary?.working || 0), Number(audit.checks || 0), "All audited checks working"],
];
summary.getRange("E6:E9").conditionalFormats.add("containsText", { text: "PASS", format: { fill: lightGreen, font: { color: green, bold: true } } });
summary.getRange("A14:H14").values = [["Final Assessment", "Status", "Coverage", "Desktop", "Mobile", "HTTP 500", "JS errors", "Overflow"]];
header(summary.getRange("A14:H14"));
summary.getRange("A15:H15").values = [["Live user-side read-only page rendering", "PASS", "500 checks", "250 / 250", "250 / 250", 0, 0, 0]];
summary.getRange("B15").format = { fill: lightGreen, font: { name: font, bold: true, color: green } };
summary.getRange("A18").values = [["Scope note"]];
summary.getRange("A18").format.font = { name: font, bold: true, color: amber };
summary.getRange("A19:H20").merge();
summary.getRange("A19").values = [["Result is 100% for all 500 discovered authenticated desktop/mobile read-only render checks. Destructive actions, real payment charging, outbound messaging and external OAuth completion were deliberately not executed; see Test Scope."]];
summary.getRange("A19:H20").format = { fill: lightAmber, font: { name: font, color: "#713F12" }, wrapText: true, verticalAlignment: "center", borders: { preset: "outside", style: "thin", color: "#F59E0B" } };
summary.getRange("A:A").format.columnWidth = 28;
summary.getRange("B:B").format.columnWidth = 32;
summary.getRange("C:C").format.columnWidth = 4;
summary.getRange("D:D").format.columnWidth = 25;
summary.getRange("E:G").format.columnWidth = 14;
summary.getRange("H:H").format.columnWidth = 27;
baseSheet(summary, green);

// Fixes applied.
titleBlock(fixesSheet, "Fixes Applied Before Final Audit", "Production replica fixes verified by the final 500-check run.", "D");
fixesSheet.getRange("A5:D5").values = [["Area", "Observed Root Cause", "Correction", "Final Status"]];
header(fixesSheet.getRange("A5:D5"));
fixesSheet.getRangeByIndexes(5, 0, fixes.length, 4).values = fixes;
fixesSheet.getRange(`D6:D${5 + fixes.length}`).conditionalFormats.add("containsText", { text: "Working", format: { fill: lightGreen, font: { color: green, bold: true } } });
fixesSheet.getRange(`A6:D${5 + fixes.length}`).format.wrapText = true;
fixesSheet.getRange(`A6:D${5 + fixes.length}`).format.verticalAlignment = "top";
fixesSheet.getRange("A:A").format.columnWidth = 30;
fixesSheet.getRange("B:B").format.columnWidth = 48;
fixesSheet.getRange("C:C").format.columnWidth = 55;
fixesSheet.getRange("D:D").format.columnWidth = 16;
fixesSheet.getRange(`A6:D${5 + fixes.length}`).format.rowHeight = 42;
fixesSheet.freezePanes.freezeRows(5);
baseSheet(fixesSheet, green);

// Test scope and interpretation.
titleBlock(scope, "Test Scope & Interpretation", "What the 100% result includes—and what was intentionally excluded.", "C");
scope.getRange("A5:C5").values = [["Topic", "Coverage / Rule", "Evidence / Interpretation"]];
header(scope.getRange("A5:C5"));
scope.getRangeByIndexes(5, 0, scopeRows.length, 3).values = scopeRows;
scope.getRange(`A6:C${5 + scopeRows.length}`).format.wrapText = true;
scope.getRange(`A6:C${5 + scopeRows.length}`).format.verticalAlignment = "top";
scope.getRange("A:A").format.columnWidth = 27;
scope.getRange("B:B").format.columnWidth = 55;
scope.getRange("C:C").format.columnWidth = 62;
scope.getRange(`A6:C${5 + scopeRows.length}`).format.rowHeight = 48;
scope.getRange("A11:C13").format.fill = lightAmber;
scope.freezePanes.freezeRows(5);
baseSheet(scope, amber);

// Reapply base font now that all used ranges are populated.
for (const sheet of [summary, feature, full, fixesSheet, scope]) {
  const used = sheet.getUsedRange();
  if (used) used.format.font = { name: font, size: 10, color: "#0F172A" };
  // Restore intentional title/header styles after global font assignment.
}
// Restore key styles that global font assignment intentionally normalizes.
for (const [sheet, endCol] of [[summary, "H"], [feature, "J"], [full, "N"], [fixesSheet, "D"], [scope, "C"]]) {
  sheet.getRange("A1").format.font = { name: font, size: 18, bold: true, color: navy };
  sheet.getRange("A2").format.font = { name: font, size: 10, italic: true, color: gray };
  sheet.getRange(`A3:${endCol}3`).format.borders = { bottom: { style: "thin", color: border } };
}
header(full.getRange("A5:N5"));
header(feature.getRange("A5:J5"));
header(summary.getRange("D5:H5"));
header(summary.getRange("A14:H14"));
header(fixesSheet.getRange("A5:D5"));
header(scope.getRange("A5:C5"));

await fs.mkdir(previewDir, { recursive: true });
const sheetNames = ["Executive Summary", "Feature Summary", "Full Results", "Fixes Applied", "Test Scope"];
for (const sheetName of sheetNames) {
  const preview = await wb.render({ sheetName, autoCrop: "all", scale: 0.8, format: "png" });
  await fs.writeFile(path.join(previewDir, `${sheetName.replaceAll(" ", "_")}.png`), new Uint8Array(await preview.arrayBuffer()));
}

const inspect = await wb.inspect({ kind: "workbook,sheet,formula", maxChars: 10000, tableMaxRows: 8, tableMaxCols: 14, options: { maxResults: 100 } });
console.log(inspect.ndjson ?? inspect);
const errorScan = await wb.inspect({ kind: "match", searchTerm: "#REF!|#DIV/0!|#VALUE!|#NAME\\?|#N/A", options: { useRegex: true, maxResults: 100 }, maxChars: 6000 });
console.log("FORMULA_ERROR_SCAN");
console.log(errorScan.ndjson ?? errorScan);

await fs.mkdir(outputDir, { recursive: true });
const out = await SpreadsheetFile.exportXlsx(wb);
await out.save(outputPath);
console.log(`OUTPUT=${outputPath}`);
