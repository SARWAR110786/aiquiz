/* Talks to the n8n engine (or the demo stand-in when config.js has no n8n address). */
(function(){
  const C = window.CONFIG || {};
  const base = (C.n8nWebhookBase || "").trim().replace(/\/?$/, "/");
  const demo = !C.n8nWebhookBase;
  async function call(path, opt = {}){
    const r = await fetch(base + path, {cache: "no-store", ...opt});
    let j = null; try{ j = await r.json(); }catch(e){}
    if (!r.ok) throw Object.assign(new Error((j && j.error) || (r.status === 404 ? "n8n workflow not found. Is it active?" : "n8n answered with error " + r.status)), {status: r.status});
    return j || {};
  }
  const post = (path, body) => call(path, {method: "POST", headers: {"Content-Type": "application/json"}, body: JSON.stringify(body)});
  const k = encodeURIComponent;
  window.API = {
    demo,
    questions: () => demo ? DEMO.questions() : call("skilltek-quiz-questions"),
    answer: body => demo ? DEMO.answer(body) : post("skilltek-quiz-answer", body),
    stats: key => demo ? DEMO.stats() : call("skilltek-quiz-results?key=" + k(key)),
    records: key => demo ? Promise.resolve({records: []}) : call("skilltek-quiz-records?key=" + k(key)),
    reset: key => demo ? DEMO.reset() : post("skilltek-quiz-reset", {key}),
    editorLoad: key => demo ? DEMO.rawQuestions().then(questions => ({questions})) : call("skilltek-quiz-editor?key=" + k(key)),
    editorSave: (key, questions) => demo ? DEMO.saveQuestions(questions) : post("skilltek-quiz-save-questions", {key, questions}),
    key: {
      get(){ try{ return sessionStorage.getItem("skt-key") || ""; }catch(e){ return ""; } },
      set(v){ try{ sessionStorage.setItem("skt-key", v); }catch(e){} },
      clear(){ try{ sessionStorage.removeItem("skt-key"); }catch(e){} }
    }
  };
})();
