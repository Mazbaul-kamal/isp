import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'ui.dart';
export 'ui.dart';

class IspApp extends StatefulWidget {
  const IspApp(this.area,this.dashboard,{super.key});
  final String area;
  final Widget Function(Api,RowData,Future<void> Function()) dashboard;
  @override State<IspApp> createState()=>_IspAppState();
}
class _IspAppState extends State<IspApp>{
  late final Api api=Api(widget.area);
  final nav=GlobalKey<NavigatorState>();
  bool loading=true;String? bootError;
  @override void initState(){super.initState();api.expired=reset;restore();}
  void reset(){nav.currentState?.popUntil((r)=>r.isFirst);if(mounted)setState((){});}
  Future<void> restore() async{try{await api.restore();bootError=null;}catch(e){bootError=api.t('নিরাপদ স্টোরেজ খোলা যায়নি।','Could not open secure storage.');}if(mounted)setState(()=>loading=false);}
  Future<void> changeLanguage() async{api.language=api.language=='bn'?'en':'bn';await api.storage.write(key:'language',value:api.language);if(mounted)setState((){});}
  @override Widget build(BuildContext c){
    ThemeData theme(Brightness b){final colors=ColorScheme.fromSeed(seedColor:const Color(0xff087657),brightness:b);
      return ThemeData(useMaterial3:true,colorScheme:colors,scaffoldBackgroundColor:b==Brightness.light?const Color(0xfff5f7f5):colors.surface,
        appBarTheme:AppBarTheme(backgroundColor:b==Brightness.light?const Color(0xfff5f7f5):colors.surface,scrolledUnderElevation:0),
        inputDecorationTheme:const InputDecorationTheme(border:OutlineInputBorder()),filledButtonTheme:FilledButtonThemeData(style:FilledButton.styleFrom(minimumSize:const Size(48,50))));
    }
    return MaterialApp(navigatorKey:nav,title:'Mkodex ISP',theme:theme(Brightness.light),darkTheme:theme(Brightness.dark),locale:Locale(api.language),
      supportedLocales:const [Locale('bn'),Locale('en')],localizationsDelegates:GlobalMaterialLocalizations.delegates,
      home:loading?const Scaffold(body:Center(child:CircularProgressIndicator())):bootError!=null?Scaffold(body:Failure(api,bootError!,restore)):
        api.token.isEmpty?LoginScreen(api,reset,changeLanguage):Workspace(key:ValueKey('${api.token}:${api.language}'),api:api,dashboard:widget.dashboard,onLanguage:changeLanguage,onLogout:reset));
  }
}
class LoginScreen extends StatefulWidget{
  const LoginScreen(this.api,this.done,this.language,{super.key});
  final Api api;final VoidCallback done,language;
  @override State<LoginScreen> createState()=>_LoginState();
}
class _LoginState extends State<LoginScreen>{
  final login=TextEditingController(),password=TextEditingController(),code=TextEditingController();late final server=TextEditingController(text:widget.api.server);
  bool sent=false,busy=false;String? error;
  @override void dispose(){login.dispose();password.dispose();code.dispose();server.dispose();super.dispose();}
  Future<void> go() async{
    if(busy)return;final a=widget.api;final customer=a.area=='customer';
    setState((){busy=true;error=null;});
    try{
      a.server=server.text.trim();
      if(login.text.trim().isEmpty)throw ApiError(a.t('লগইনের তথ্য দিন।','Enter your login.'));
      if(customer&&!sent){await a.json('otp',method:'POST',data:{'login':login.text.trim()});if(mounted)setState(()=>sent=true);}
      else{final r=await a.json('login',method:'POST',data:{'login':login.text.trim(),if(!customer)'password':password.text,if(code.text.isNotEmpty)'code':code.text.trim()});
        await a.signIn(r['token']);widget.done();}
    }catch(e){if(mounted)setState(()=>error='$e');}finally{if(mounted)setState(()=>busy=false);}
  }
  @override Widget build(BuildContext c){final a=widget.api;final customer=a.area=='customer';
    return Scaffold(appBar:AppBar(actions:[TextButton(onPressed:widget.language,child:Text(a.t('English','বাংলা')))]),body:SafeArea(child:Center(child:ConstrainedBox(constraints:const BoxConstraints(maxWidth:480),child:ListView(shrinkWrap:true,padding:const EdgeInsets.symmetric(horizontal:24,vertical:20),children:[
      Align(alignment:Alignment.centerLeft,child:Container(width:58,height:58,decoration:BoxDecoration(color:const Color(0xff0b795a),borderRadius:BorderRadius.circular(16)),child:Icon(customer?Icons.wifi:Icons.engineering_outlined,color:Colors.white,size:32))),
      const SizedBox(height:20),Text('Mkodex ISP',style:Theme.of(c).textTheme.headlineLarge?.copyWith(fontWeight:FontWeight.bold)),
      Text(customer?a.t('গ্রাহক সেবা','Customer service'):a.t('মাঠকর্মীর প্যানেল','Field operations'),style:Theme.of(c).textTheme.titleMedium),const SizedBox(height:28),
      if(const String.fromEnvironment('ISP_SERVER').isEmpty)...[TextField(controller:server,enabled:!busy&&!sent,keyboardType:TextInputType.url,decoration:InputDecoration(labelText:a.t('আইএসপি সার্ভারের ঠিকানা','ISP server address'),hintText:'https://…')),const SizedBox(height:12)],
      TextField(controller:login,enabled:!busy&&!sent,autocorrect:false,decoration:InputDecoration(labelText:customer?a.t('মোবাইল, গ্রাহক আইডি বা PPPoE','Mobile, customer ID or PPPoE'):a.t('ইমেইল বা মোবাইল','Email or mobile'))),
      if(!customer)...[const SizedBox(height:12),TextField(controller:password,obscureText:true,autocorrect:false,decoration:InputDecoration(labelText:a.t('পাসওয়ার্ড','Password')))],
      if(!customer||sent)...[const SizedBox(height:12),TextField(controller:code,keyboardType:TextInputType.number,autofillHints:const [AutofillHints.oneTimeCode],decoration:InputDecoration(labelText:customer?a.t('এসএমএস কোড','SMS code'):a.t('২এফএ কোড (চালু থাকলে)','Authenticator code (if enabled)')))],
      if(error!=null)Padding(padding:const EdgeInsets.only(top:12),child:Text(error!,style:TextStyle(color:Theme.of(c).colorScheme.error))),
      const SizedBox(height:20),FilledButton(onPressed:busy?null:go,child:Text(busy?a.t('অপেক্ষা করুন…','Please wait…'):customer&&!sent?a.t('কোড পাঠান','Send code'):a.t('প্রবেশ করুন','Sign in'))),
      if(sent)TextButton(onPressed:busy?null:()=>setState((){sent=false;code.clear();}),child:Text(a.t('নম্বর বদলান বা নতুন কোড নিন','Change number or request another code')))
    ])))));
  }
}
class Workspace extends StatefulWidget {
  const Workspace({required this.api,required this.dashboard,required this.onLanguage,required this.onLogout,super.key});
  final Api api;final Widget Function(Api,RowData,Future<void> Function()) dashboard;
  final VoidCallback onLanguage,onLogout;
  @override State<Workspace> createState()=>_WorkspaceState();
}
class _WorkspaceState extends State<Workspace>{
  RowData? home; String? error;
  @override void initState(){super.initState();refresh();}
  Future<void> refresh() async{try{final data=await widget.api.json('home') as RowData;if(mounted)setState((){home=data;error=null;});}catch(e){if(mounted)setState(()=>error='$e');}}
  Future<void> logout() async{
    final a=widget.api;
    try{await a.json('session',method:'DELETE');}on ApiError catch(e){if(e.status!=401&&e.status!=403&&e.status!=404){if(mounted)notice(context,e.message);return;}}
    await a.forget();widget.onLogout();
  }
  @override Widget build(BuildContext c){final a=widget.api;
    return Scaffold(appBar:AppBar(title:const Text('Mkodex ISP'),actions:[TextButton(onPressed:widget.onLanguage,child:Text(a.t('English','বাংলা'))),IconButton(icon:const Icon(Icons.logout),tooltip:a.t('সাইন আউট','Sign out'),onPressed:logout)]),
      body:SafeArea(child:error!=null?Failure(a,error!,refresh):home==null?const Center(child:CircularProgressIndicator()):RefreshIndicator(onRefresh:refresh,child:ListView(physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.symmetric(horizontal:18,vertical:10),children:[widget.dashboard(a,home!,refresh)]))));
  }
}
