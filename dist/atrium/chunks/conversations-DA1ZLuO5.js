import { t as e } from "./DromedaryAsk-C08rCNvD.js";
import { AtriumIntegrationScreen as t, AtriumNoAccess as n, atriumStatus as r, integrationData as i, navigateTo as a, useAtriumIntegration as o, useHead as s } from "@refactor-circus/atrium";
import { UAlert as c, UBadge as l, UButton as u, UCard as d, UDashboardNavbar as f, UDashboardPanel as p, UEmpty as m, USkeleton as h } from "@refactor-circus/atrium/ui";
import { Fragment as g, createBlock as _, createCommentVNode as v, createElementBlock as y, createElementVNode as b, createTextVNode as x, createVNode as S, defineComponent as C, onMounted as w, openBlock as T, ref as E, renderList as D, shallowRef as O, toDisplayString as k, unref as A, withCtx as j } from "vue";
import { useI18n as M } from "vue-i18n";
// src/pages/conversations/index.vue?vue&type=script&setup=true&lang.ts
var N = {
	class: "space-y-4",
	"data-testid": "dromedary-conversations-page"
}, P = {
	key: 4,
	class: "space-y-2",
	"data-testid": "dromedary-conversations"
}, F = { class: "flex min-w-0 flex-wrap items-center justify-between gap-3" }, I = { class: "min-w-0" }, L = { class: "truncate font-medium" }, R = { class: "text-sm text-muted" }, z = { class: "ms-2 tabular-nums" }, B = /* @__PURE__ */ C({
	__name: "index",
	setup(C) {
		let { t: B, locale: V } = M(), { client: H } = o("dromedary"), U = O([]), W = O(null), G = O(null), K = E(!0);
		s({ title: () => B("dromedary.title") });
		async function q(e = null) {
			if (H) {
				K.value = !0, G.value = null;
				try {
					let t = i(await H.GET("/conversations", { params: { query: e === null ? {} : { cursor: e } } }));
					U.value = e === null ? t.data : [...U.value, ...t.data], W.value = t.meta?.next_cursor ?? null;
				} catch (e) {
					G.value = e;
				} finally {
					K.value = !1;
				}
			}
		}
		async function J(e) {
			e.conversation && await a(`/dromedary/conversations/${e.conversation}`);
		}
		let Y = (e) => new Date(e).toLocaleString(V.value);
		return w(() => void q()), (i, a) => {
			let o = f, s = n, C = c, w = h, E = m, O = l, M = u, V = d, H = t, X = p;
			return T(), _(X, null, {
				header: j(() => [S(o, { title: A(B)("dromedary.title") }, null, 8, ["title"])]),
				body: j(() => [S(H, { "screen-key": "dromedary.conversations" }, {
					default: j(() => [b("div", N, [S(e, { onAsked: J }), ("atriumStatus" in i ? i.atriumStatus : A(r))(A(G)) === 403 ? (T(), _(s, { key: 0 })) : A(G) ? (T(), _(C, {
						key: 1,
						color: "error",
						title: A(B)("dromedary.conversations.load_failed"),
						"data-testid": "dromedary-conversations-failed"
					}, null, 8, ["title"])) : A(K) && A(U).length === 0 ? (T(), _(w, {
						key: 2,
						class: "h-24"
					})) : A(U).length === 0 ? (T(), _(E, {
						key: 3,
						icon: "i-lucide-message-circle-question",
						title: A(B)("dromedary.conversations.empty"),
						description: A(B)("dromedary.conversations.empty_description"),
						"data-testid": "dromedary-conversations-empty"
					}, null, 8, ["title", "description"])) : (T(), y("div", P, [(T(!0), y(g, null, D(A(U), (e) => (T(), _(V, {
						key: e.id,
						"data-testid": `dromedary-conversation-${e.id}`
					}, {
						default: j(() => [b("div", F, [b("div", I, [b("p", L, k(e.title), 1), b("p", R, [S(O, {
							color: "neutral",
							variant: "subtle",
							size: "sm",
							label: e.source
						}, null, 8, ["label"]), b("span", z, k(Y(e.updated_at)), 1)])]), S(M, {
							to: `/dromedary/conversations/${e.id}`,
							color: "neutral",
							variant: "subtle",
							"trailing-icon": "i-lucide-arrow-right",
							"data-testid": "dromedary-conversation-open"
						}, {
							default: j(() => [x(k(A(B)("dromedary.conversations.open")), 1)]),
							_: 1
						}, 8, ["to"])])]),
						_: 2
					}, 1032, ["data-testid"]))), 128)), A(W) ? (T(), _(M, {
						key: 0,
						color: "neutral",
						variant: "ghost",
						loading: A(K),
						"data-testid": "dromedary-conversations-more",
						onClick: a[0] ||= (e) => q(A(W))
					}, {
						default: j(() => [x(k(A(B)("dromedary.conversations.more")), 1)]),
						_: 1
					}, 8, ["loading"])) : v("", !0)]))])]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { B as default };
