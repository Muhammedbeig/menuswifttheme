(()=>{wp.customize("msw[design]",n=>{n.bind(e=>{let s=window.mswDesigns[e]||{};for(let i in s)wp.customize(`msw[${i}]`,w=>w.set(s[i]))})});})();
