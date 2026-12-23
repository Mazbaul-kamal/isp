import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'api.dart';
export 'api.dart';

String money(Api a,dynamic n)=>'৳ ${NumberFormat('#,##,##0.##',a.language=='bn'?'bn_BD':'en_IN').format(num.tryParse('${n??0}')??0)}';
String label(Api a, dynamic value){
  final text='${value??''}';
  const names={'active':'সক্রিয়','terminated':'বন্ধ','expired':'মেয়াদোত্তীর্ণ','suspended':'স্থগিত','pending':'অপেক্ষমাণ','verified':'যাচাইকৃত','void':'বাতিল','rejected':'প্রত্যাখ্যাত','unpaid':'অপরিশোধিত','paid':'পরিশোধিত','partial':'আংশিক','open':'খোলা','assigned':'বরাদ্দ','in_progress':'কাজ চলছে','on_hold':'অপেক্ষায়','resolved':'সমাধান হয়েছে','closed':'বন্ধ','cash':'নগদ'};
  return a.language=='bn' && names.containsKey(text) ? names[text]! : text.replaceAll('_',' ');
}
void notice(BuildContext c,String text){ScaffoldMessenger.of(c).showSnackBar(SnackBar(content:Text(text)));}
class Failure extends StatelessWidget{
  const Failure(this.api,this.message,this.retry,{super.key});
  final Api api; final String message; final VoidCallback retry;
  @override Widget build(BuildContext c)=>Center(child:Padding(padding:const EdgeInsets.all(24),child:Column(mainAxisSize:MainAxisSize.min,children:[Text(message,textAlign:TextAlign.center),const SizedBox(height:12),OutlinedButton.icon(onPressed:retry,icon:const Icon(Icons.refresh),label:Text(api.t('আবার চেষ্টা করুন','Retry')))])));
}
class SummaryCard extends StatelessWidget{
  const SummaryCard(this.caption,this.value,this.detail,{super.key});
  final String caption,value,detail;
  @override Widget build(BuildContext c)=>Container(width:double.infinity,padding:const EdgeInsets.all(22),decoration:BoxDecoration(color:const Color(0xff115b4b),borderRadius:BorderRadius.circular(20)),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
    Text(caption,style:const TextStyle(color:Colors.white,fontSize:15)),const SizedBox(height:8),Text(value,style:const TextStyle(color:Colors.white,fontSize:30,fontWeight:FontWeight.w700)),if(detail.isNotEmpty)Padding(padding:const EdgeInsets.only(top:8),child:Text(detail,style:const TextStyle(color:Colors.white))) ]));
}
class ActionTile extends StatelessWidget{
  const ActionTile(this.icon,this.title,this.onTap,{this.detail,super.key});
  final IconData icon; final String title; final String? detail; final VoidCallback onTap;
  @override Widget build(BuildContext c)=>Card(child:ListTile(contentPadding:const EdgeInsets.symmetric(horizontal:16,vertical:5),leading:Icon(icon,color:Theme.of(c).colorScheme.primary),title:Text(title),subtitle:detail==null?null:Text(detail!),trailing:const Icon(Icons.chevron_right),onTap:onTap));
}

class Records extends StatefulWidget{
  const Records(this.api,this.title,this.path,this.tile,{this.search=false,super.key});
  final Api api;final String title,path;final bool search;final Widget Function(BuildContext,RowData,VoidCallback) tile;
  @override State<Records> createState()=>_RecordsState();
}
class _RecordsState extends State<Records>{
  final rows=<RowData>[];final query=TextEditingController();
  int page=0,last=1,revision=0;bool busy=false;String? error;
  @override void initState(){super.initState();load(reset:true);}
  @override void dispose(){query.dispose();super.dispose();}
  Future<void> load({bool reset=false}) async{
    if(busy&&!reset)return;
    final rev=++revision;
    setState((){if(reset){page=0;last=1;rows.clear();}busy=true;error=null;});
    try{final r=await widget.api.json('${widget.path}?page=${page+1}&q=${Uri.encodeQueryComponent(query.text.trim())}');
      if(!mounted||rev!=revision)return;
      setState((){rows.addAll(List<RowData>.from(r['data']));page=r['current_page'];last=r['last_page'];});
    }catch(e){if(mounted&&rev==revision)setState(()=>error='$e');}
    finally{if(mounted&&rev==revision)setState(()=>busy=false);}
  }
  @override Widget build(BuildContext c){final a=widget.api;return Scaffold(appBar:AppBar(title:Text(widget.title)),body:SafeArea(child:RefreshIndicator(onRefresh:()=>load(reset:true),child:ListView(padding:const EdgeInsets.all(16),physics:const AlwaysScrollableScrollPhysics(),children:[
    if(widget.search) TextField(controller:query,textInputAction:TextInputAction.search,onSubmitted:(_)=>load(reset:true),decoration:InputDecoration(labelText:a.t('নাম, আইডি বা মোবাইল','Name, ID or mobile'),suffixIcon:IconButton(icon:const Icon(Icons.search),tooltip:a.t('খুঁজুন','Search'),onPressed:()=>load(reset:true)))),
    ...rows.map((r)=>widget.tile(c,r,()=>load(reset:true))),
    if(error!=null)Failure(a,error!,()=>load()) else if(busy)const Center(child:CircularProgressIndicator()) else if(rows.isEmpty)Padding(padding:const EdgeInsets.all(24),child:Text(a.t('কোনো রেকর্ড পাওয়া যায়নি।','No records found.'))) else if(page<last)OutlinedButton(onPressed:load,child:Text(a.t('আরও দেখুন','Load more')))
  ]))));}
}

Future<T?> openPage<T>(BuildContext c,Widget page)=>Navigator.of(c).push<T>(MaterialPageRoute(builder:(_)=>page));

class Entry{
  const Entry(this.key,this.label,{this.required=true,this.numeric=false,this.options,this.initial='',this.extraLines=1});
  final String key,label,initial;final bool required,numeric;final Map<String,String>? options;final int extraLines;
}
class EntryPage extends StatefulWidget{
  const EntryPage(this.api,this.title,this.entries,this.save,{this.extra,this.hint,super.key});
  final Api api;final String title;final List<Entry> entries;final Future<String> Function(RowData) save;final Widget? extra;final String? hint;
  @override State<EntryPage> createState()=>_EntryPageState();
}
class _EntryPageState extends State<EntryPage>{
  final form=GlobalKey<FormState>();final values=<String,dynamic>{};bool busy=false;String? error;
  Future<void> submit() async{
    if(busy||!form.currentState!.validate())return;
    form.currentState!.save();setState((){busy=true;error=null;});
    try{final message=await widget.save(Map.of(values));if(mounted){notice(context,message);Navigator.pop(context,true);}}
    catch(e){if(mounted)setState(()=>error='$e');}
    finally{if(mounted)setState(()=>busy=false);}
  }
  @override Widget build(BuildContext c)=>Scaffold(appBar:AppBar(title:Text(widget.title)),body:SafeArea(child:Form(key:form,child:ListView(padding:const EdgeInsets.all(20),children:[
    if(widget.hint!=null)Padding(padding:const EdgeInsets.only(bottom:16),child:Text(widget.hint!)),
    for(final e in widget.entries) Padding(padding:const EdgeInsets.only(bottom:16),child:
      e.options!=null?DropdownButtonFormField<String>(initialValue:e.options!.keys.first,decoration:InputDecoration(labelText:e.label),isExpanded:true,items:e.options!.entries.map((i)=>DropdownMenuItem(value:i.key,child:Text(i.value))).toList(),onChanged:busy?null:(_){},onSaved:(v)=>values[e.key]=v):
      TextFormField(initialValue:e.initial,enabled:!busy,keyboardType:e.numeric?const TextInputType.numberWithOptions(decimal:true):TextInputType.text,maxLines:e.extraLines,decoration:InputDecoration(labelText:e.label),validator:(v)=>e.required&&(v==null||v.trim().isEmpty)?widget.api.t('তথ্য দিন','Required'):null,onSaved:(v){final s=(v??'').trim();if(s.isNotEmpty){values[e.key]=s;}else{values.remove(e.key);}})),
    if(widget.extra!=null)widget.extra!,if(error!=null)Text(error!,style:TextStyle(color:Theme.of(c).colorScheme.error)),const SizedBox(height:12),
    FilledButton(onPressed:busy?null:submit,child:Text(busy?widget.api.t('পাঠানো হচ্ছে…','Sending…'):widget.api.t('নিশ্চিত করুন','Confirm')))
  ]))));
}
