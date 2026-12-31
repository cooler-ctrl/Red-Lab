document.addEventListener('DOMContentLoaded',()=>{
    const data=JSON.parse(document.querySelector('#builderData').textContent);
    const kind=document.querySelector('#builderKind'), item=document.querySelector('#builderItem'), slug=document.querySelector('#builderSlug'), json=document.querySelector('#builderJson');
    const templates={
        course:{title:'Kurs i ri',category:'Bazat',category_slug:'bazat',difficulty:'Fillestar',duration:'10 minuta',description:'Përshkrimi',lessons:[{slug:'mesimi-1',title:'Mësimi 1',objectives:['Objektivi'],sections:[{heading:'Koncepti',body:'Përmbajtja'}],example:{title:'Shembull',body:'Shembulli praktik'}}],quiz:[{question:'Pyetja?',options:{a:'Po',b:'Jo'},correct:'a',explanation:'Shpjegimi'}]},
        mission:{title:'Mision i ri',category:'Bazat',category_slug:'bazat',difficulty:'Fillestar',duration:'15 minuta',summary:'Përmbledhja',scenario:'Skenari fiktiv',objectives:['Objektivi'],evidence:[{asset:'asset-1',signal:'Vëzhgimi',review:'Rekomandimi'}],steps:[{id:'hapi-1',title:'Hapi 1',detail:'Detyra'}],quiz:[{question:'Pyetja?',options:{a:'Po',b:'Jo'},correct:'a',explanation:'Shpjegimi'}]}
    };
    const english=document.querySelector('#builderEnglish');
    document.querySelector('#copyEnglishStructure').onclick=()=>{english.value=json.value;};
    function load(){
        const value=item.value;slug.value=value;
        const source=JSON.parse(JSON.stringify(value?data[kind.value][value]:templates[kind.value]));
        english.value=source.translations?.en?JSON.stringify(source.translations.en,null,2):'';
        delete source.translations;json.value=JSON.stringify(source,null,2);
    }
    function refresh(){item.replaceChildren(new Option('Krijo të ri',''));for(const [key,value] of Object.entries(data[kind.value]))item.add(new Option(value.title,key));load();}
    kind.onchange=refresh;item.onchange=load;refresh();
});
