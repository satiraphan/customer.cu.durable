	fn.app.counting.lookup = function(){
		$.post("apps/counting/xhr/action-lookup.php",$("form[name=form_lookup_counting]").serialize(),function(response){
			if(response.success){
				window.history.back();
			}else{
				fn.notify.warnbox(response.msg,"Oops...");
			}
		},"json");
		return false;
	};

	fn.app.counting.export_excel = function(counting_id){
		App.startLoading();
		$.post("apps/counting/xhr/action-export-counting-progress.php",{counting_id: counting_id},function(response){
			App.stopLoading();
			if(response.success){
				window.open(response.src);
			}else{
				fn.notify.warnbox(response.msg,"Oops...");
			}
		},"json");
		return false;
	};
