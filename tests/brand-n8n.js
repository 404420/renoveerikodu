const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.join(__dirname, '../scripts/n8n');
const wf = type => JSON.parse(fs.readFileSync(path.join(root, 'rk-brand-'+type+'.json'), 'utf8'));
const context = wf('context'), check = wf('check');
const run = (w, name, json, revision = 2) => JSON.parse(JSON.stringify(vm.runInNewContext(
    '(function(){'+w.nodes.find(n=>n.name===name).parameters.jsCode+'})()',
    {$input:{all:()=>[{json}]}, $:()=>({first:()=>({json:{revision}})}), Buffer}
)));
const rk = {tenant:'rk-meistrid',role:'email'};
for (const w of [context,check]) {
  assert.equal(w.active,false);
  assert.equal(w.nodes.length,4);
  const api = w.nodes.find(n=>n.name==='RK Brand API');
  assert.equal(api.parameters.url,'https://www.renoveerikodu.ee/admin/brand-api');
  assert.equal(api.parameters.options.redirect.redirect.followRedirects,false);
  assert.equal(api.credentials,undefined);
  assert.equal(w.settings.saveDataErrorExecution,'none');
  assert.throws(()=>run(w,'Validate RK input',{tenant:'ai-angels',role:'email',revision:2,content:'test'}));
  assert.throws(()=>run(w,'Validate RK input',{...rk,role:'quotes',revision:2,content:'test'}));
}
assert.deepEqual(run(context,'Validate RK input',{...rk,extra:'removed'}),[{json:rk}]);
const goodContext={...rk,schema_version:1,revision:2,profile:{name:'RK'},role_guidance:'Test',must_review:true};
assert.equal(run(context,'Verify RK response',goodContext)[0].json.revision,2);
assert.throws(()=>run(context,'Verify RK response',{...goodContext,must_review:false}));
assert.throws(()=>run(context,'Verify RK response',{...goodContext,role:'seo'}));
assert.deepEqual(run(check,'Validate RK input',{...rk,revision:2,content:'Tere',personal:'removed'}),[{json:{revision:2,content:'Tere'}}]);
assert.throws(()=>run(check,'Validate RK input',{...rk,revision:2,content:'ä'.repeat(31000)}));
assert.throws(()=>run(check,'Validate RK input',{...rk,revision:'2',content:'Tere'}));
const goodCheck={...rk,revision:2,status:'no_flags',must_review:true,findings:[]};
assert.equal(run(check,'Verify RK response',goodCheck)[0].json.sendAllowed,false);
assert.equal(run(check,'Verify RK response',goodCheck)[0].json.contentApproved,false);
for(const s of ['review','blocked']) assert.throws(()=>run(check,'Verify RK response',{...goodCheck,status:s}));
assert.throws(()=>run(check,'Verify RK response',{...goodCheck,revision:1}));
assert.throws(()=>run(check,'Verify RK response',{...goodCheck,findings:[{}]}));
assert.throws(()=>run(check,'Verify RK response',{...goodCheck,tenant:'ai-angels'}));
console.log('RK n8n connector: all assertions passed (mocked nodes, no live n8n or network).');
