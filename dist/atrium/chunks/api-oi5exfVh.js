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
export { n as i, i as n, t as r, r as t };
