import { AtriumIntegrationError as e } from "@refactor-circus/atrium";
// src/components/api.ts
function t(e) {
	return e === "answered" || e === "failed" || e === "cancelled";
}
function n(e) {
	switch (e) {
		case "answered": return "success";
		case "failed": return "error";
		case "cancelled": return "warning";
		case "running": return "info";
		default: return "neutral";
	}
}
function r(t) {
	if (!(t instanceof e) || t.status !== 422) return {};
	let n = t.body?.errors;
	return typeof n == "object" && n ? n : {};
}
function i(e) {
	return Object.values(r(e))[0]?.[0] ?? null;
}
var a = [
	"today",
	"yesterday",
	"last_7_days",
	"last_30_days",
	"last_90_days",
	"last_12_months",
	"this_month",
	"last_month",
	"this_year",
	"all_time"
], o = {
	key: "dromedary.chart",
	width: 6,
	height: 3
};
export { t as a, i, a as n, n as o, r, o as t };
