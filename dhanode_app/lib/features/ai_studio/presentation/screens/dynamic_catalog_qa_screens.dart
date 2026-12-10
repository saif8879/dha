import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/catalog_qa_repository.dart';

class AiProductsPricingScreen extends StatefulWidget {
  const AiProductsPricingScreen({super.key});
  @override
  State<AiProductsPricingScreen> createState() =>
      _AiProductsPricingScreenState();
}

class _AiProductsPricingScreenState extends State<AiProductsPricingScreen> {
  final _repository = CatalogQaRepository();
  final _search = TextEditingController();
  late Future<List<Map<String, dynamic>>> _future;
  String? _category;
  bool _activeBranchOnly = false;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() => setState(() => _future = _repository.products(
      search: _search.text.trim(),
      category: _category,
      branchId: _activeBranchOnly ? _repository.activeBranch : null));

  Future<void> _productDialog([Map<String, dynamic>? product]) async {
    final name = TextEditingController(text: product?['name']?.toString());
    final sku = TextEditingController(text: product?['sku']?.toString());
    final category =
        TextEditingController(text: product?['category']?.toString());
    final description =
        TextEditingController(text: product?['description']?.toString());
    final price = TextEditingController(
        text: product == null
            ? ''
            : (((product['price_minor'] as num?) ?? 0) / 100)
                .toStringAsFixed(2));
    final currency =
        TextEditingController(text: product?['currency']?.toString() ?? 'INR');
    final features = TextEditingController(
        text: ((product?['features'] as List?) ?? []).join(', '));
    final discount =
        TextEditingController(text: product?['discount_rule']?.toString());
    final stock =
        TextEditingController(text: product?['stock_quantity']?.toString());
    XFile? selectedImage;
    Uint8List? selectedImageBytes;
    bool removeImage = false;
    bool branchOnly = product?['branch_id'] != null;
    final formKey = GlobalKey<FormState>();
    final saved = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
          builder: (context, setDialogState) => AlertDialog(
                title: Text(product == null ? 'Add Product' : 'Edit Product'),
                content: SizedBox(
                    width: 520,
                    child: Form(
                        key: formKey,
                        child: SingleChildScrollView(
                            child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                              _productImagePicker(
                                  existingUrl:
                                      product?['image_url']?.toString(),
                                  selectedBytes: selectedImageBytes,
                                  removed: removeImage,
                                  onPick: () async {
                                    final picked = await ImagePicker()
                                        .pickImage(
                                            source: ImageSource.gallery,
                                            imageQuality: 88,
                                            maxWidth: 2000,
                                            maxHeight: 2000);
                                    if (picked == null) return;
                                    final bytes = await picked.readAsBytes();
                                    setDialogState(() {
                                      selectedImage = picked;
                                      selectedImageBytes = bytes;
                                      removeImage = false;
                                    });
                                  },
                                  onRemove: () => setDialogState(() {
                                        selectedImage = null;
                                        selectedImageBytes = null;
                                        removeImage = true;
                                      })),
                              const SizedBox(height: 12),
                              _field(name, 'Product name', required: true),
                              _field(sku, 'SKU'),
                              _field(category, 'Category'),
                              _field(description, 'Description', lines: 3),
                              Row(children: [
                                Expanded(
                                    child: _field(price, 'Price',
                                        required: true, number: true)),
                                const SizedBox(width: 8),
                                SizedBox(
                                    width: 90,
                                    child: _field(currency, 'Currency',
                                        required: true))
                              ]),
                              _field(features, 'Features',
                                  hint: 'Comma-separated'),
                              _field(discount, 'Discount rule', lines: 2),
                              _field(stock, 'Stock quantity', number: true),
                              if (_repository.activeBranch != null)
                                SwitchListTile(
                                  contentPadding: EdgeInsets.zero,
                                  value: branchOnly,
                                  title: Text(
                                      'Only ${_repository.activeBranchName ?? 'active branch'}'),
                                  subtitle: const Text(
                                      'Off means product is available business-wide'),
                                  onChanged: (value) =>
                                      setDialogState(() => branchOnly = value),
                                ),
                            ])))),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(dialogContext, false),
                      child: const Text('Cancel')),
                  FilledButton(
                      onPressed: () {
                        if (formKey.currentState!.validate()) {
                          Navigator.pop(dialogContext, true);
                        }
                      },
                      child: const Text('Save')),
                ],
              )),
    );
    if (saved != true) return;
    try {
      await _repository.saveProduct({
        'name': name.text.trim(),
        'sku': sku.text.trim().isEmpty ? null : sku.text.trim(),
        'category': category.text.trim().isEmpty ? null : category.text.trim(),
        'description': description.text.trim(),
        'price_minor': ((double.tryParse(price.text) ?? 0) * 100).round(),
        'currency': currency.text.trim().toUpperCase(),
        'features': features.text
            .split(',')
            .map((value) => value.trim())
            .where((value) => value.isNotEmpty)
            .toList(),
        'discount_rule': discount.text.trim(),
        'stock_quantity': int.tryParse(stock.text),
        'status': 'active',
        if (branchOnly) 'branch_id': _repository.activeBranch,
      },
          publicId: product?['public_id']?.toString(),
          imagePath: selectedImage?.path,
          imageName: selectedImage?.name,
          removeImage: removeImage);
      _reload();
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    }
  }

  Widget _field(TextEditingController controller, String label,
          {String? hint,
          int lines = 1,
          bool required = false,
          bool number = false}) =>
      Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: TextFormField(
            controller: controller,
            maxLines: lines,
            keyboardType: number ? TextInputType.number : null,
            validator: required
                ? (value) =>
                    value == null || value.trim().isEmpty ? 'Required' : null
                : null,
            decoration: InputDecoration(
                labelText: label,
                hintText: hint,
                border: const OutlineInputBorder()),
          ));

  Widget _productImagePicker(
      {String? existingUrl,
      Uint8List? selectedBytes,
      required bool removed,
      required Future<void> Function() onPick,
      required VoidCallback onRemove}) {
    final hasImage = selectedBytes != null ||
        (!removed && existingUrl != null && existingUrl.isNotEmpty);
    return Container(
        width: double.infinity,
        height: 160,
        decoration: BoxDecoration(
            color: const Color(0xFFF6F9FF),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFCFE0F7))),
        clipBehavior: Clip.antiAlias,
        child: Stack(fit: StackFit.expand, children: [
          if (selectedBytes != null)
            Image.memory(selectedBytes, fit: BoxFit.cover)
          else if (!removed && existingUrl != null && existingUrl.isNotEmpty)
            Image.network(existingUrl,
                fit: BoxFit.cover,
                errorBuilder: (_, __, ___) => _emptyProductImage())
          else
            _emptyProductImage(),
          Positioned(
              left: 10,
              bottom: 10,
              child: FilledButton.tonalIcon(
                  onPressed: onPick,
                  icon: Icon(hasImage
                      ? Icons.edit_outlined
                      : Icons.add_photo_alternate_outlined),
                  label:
                      Text(hasImage ? 'Change image' : 'Add product image'))),
          if (hasImage)
            Positioned(
                right: 10,
                top: 10,
                child: IconButton.filledTonal(
                    tooltip: 'Remove image',
                    onPressed: onRemove,
                    icon: const Icon(Icons.delete_outline)))
        ]));
  }

  Widget _emptyProductImage() => const ColoredBox(
      color: Color(0xFFF6F9FF),
      child: Center(
          child: Column(mainAxisSize: MainAxisSize.min, children: [
        Icon(Icons.add_photo_alternate_outlined,
            size: 42, color: Color(0xFF0A66E8)),
        SizedBox(height: 6),
        Text('JPG, PNG or WebP · up to 5 MB',
            style: TextStyle(fontSize: 12, color: Color(0xFF64748B)))
      ])));

  Widget _productThumbnail(Map<String, dynamic> item) {
    final url = item['image_url']?.toString();
    if (url == null || url.isEmpty) {
      return const CircleAvatar(child: Icon(Icons.inventory_2_outlined));
    }
    return ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: Image.network(url,
            width: 52,
            height: 52,
            fit: BoxFit.cover,
            errorBuilder: (_, __, ___) =>
                const CircleAvatar(child: Icon(Icons.broken_image_outlined))));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: DhanodeAuthenticatedHeader(
            title: 'Product Catalog',
            showScopeFilters: true,
            onScopeChanged: _reload),
        floatingActionButton: FloatingActionButton.extended(
            onPressed: _productDialog,
            icon: const Icon(Icons.add),
            label: const Text('Add Product')),
        body: Column(children: [
          Padding(
              padding: const EdgeInsets.all(12),
              child: Column(children: [
                TextField(
                    controller: _search,
                    onSubmitted: (_) => _reload(),
                    decoration: InputDecoration(
                        prefixIcon: const Icon(Icons.search),
                        hintText: 'Search product, SKU or description',
                        suffixIcon: IconButton(
                            onPressed: _reload,
                            icon: const Icon(Icons.arrow_forward)),
                        border: const OutlineInputBorder())),
                const SizedBox(height: 8),
                Row(children: [
                  FilterChip(
                      label: const Text('All branches'),
                      selected: !_activeBranchOnly,
                      onSelected: (_) {
                        _activeBranchOnly = false;
                        _reload();
                      }),
                  if (_repository.activeBranch != null) ...[
                    const SizedBox(width: 8),
                    FilterChip(
                        label: Text(
                            _repository.activeBranchName ?? 'Active branch'),
                        selected: _activeBranchOnly,
                        onSelected: (_) {
                          _activeBranchOnly = true;
                          _reload();
                        })
                  ],
                ]),
              ])),
          Expanded(
              child: RefreshIndicator(
                  onRefresh: () async => _reload(),
                  child: FutureBuilder<List<Map<String, dynamic>>>(
                    future: _future,
                    builder: (context, snapshot) {
                      if (snapshot.connectionState == ConnectionState.waiting) {
                        return const Center(child: CircularProgressIndicator());
                      }
                      if (snapshot.hasError) {
                        return ListView(children: [
                          const SizedBox(height: 120),
                          Center(child: Text(snapshot.error.toString()))
                        ]);
                      }
                      final products = snapshot.data ?? [];
                      final categories = products
                          .map((item) => item['category']?.toString())
                          .whereType<String>()
                          .where((value) => value.isNotEmpty)
                          .toSet()
                          .toList()
                        ..sort();
                      final visible = _category == null
                          ? products
                          : products
                              .where((item) => item['category'] == _category)
                              .toList();
                      return ListView(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 90),
                          children: [
                            if (categories.isNotEmpty)
                              SingleChildScrollView(
                                  scrollDirection: Axis.horizontal,
                                  child: Row(children: [
                                    ChoiceChip(
                                        label: const Text('All'),
                                        selected: _category == null,
                                        onSelected: (_) =>
                                            setState(() => _category = null)),
                                    ...categories.map((value) => Padding(
                                        padding: const EdgeInsets.only(left: 6),
                                        child: ChoiceChip(
                                            label: Text(value),
                                            selected: _category == value,
                                            onSelected: (_) => setState(
                                                () => _category = value)))),
                                  ])),
                            if (visible.isEmpty)
                              const Padding(
                                  padding: EdgeInsets.only(top: 120),
                                  child: Center(
                                      child: Text(
                                          'No products found. Tap Add Product.'))),
                            ...visible.map((item) => Card(
                                    child: ListTile(
                                  onTap: () => _productDialog(item),
                                  leading: _productThumbnail(item),
                                  title: Text(
                                      item['name']?.toString() ?? 'Product',
                                      style: const TextStyle(
                                          fontWeight: FontWeight.w700)),
                                  subtitle: Text([
                                    if (item['category'] != null)
                                      item['category'],
                                    if (item['branch_name'] != null)
                                      item['branch_name'],
                                    if (item['stock_quantity'] != null)
                                      'Stock: ${item['stock_quantity']}'
                                  ].join(' • ')),
                                  trailing: Column(
                                      mainAxisAlignment:
                                          MainAxisAlignment.center,
                                      children: [
                                        Text(
                                            '${item['currency'] ?? 'INR'} ${(((item['price_minor'] as num?) ?? 0) / 100).toStringAsFixed(2)}',
                                            style: const TextStyle(
                                                color: Colors.green,
                                                fontWeight: FontWeight.bold)),
                                        const Icon(Icons.edit_outlined,
                                            size: 18)
                                      ]),
                                ))),
                          ]);
                    },
                  ))),
        ]),
      );
}

class AiBusinessQuestionsScreen extends StatefulWidget {
  const AiBusinessQuestionsScreen({super.key});
  @override
  State<AiBusinessQuestionsScreen> createState() =>
      _AiBusinessQuestionsScreenState();
}

class _AiBusinessQuestionsScreenState extends State<AiBusinessQuestionsScreen> {
  final _repository = CatalogQaRepository();
  final _search = TextEditingController();
  late Future<List<Map<String, dynamic>>> _future;
  bool _activeBranchOnly = false;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() => setState(() => _future = _repository.qaEntries(
      search: _search.text.trim(),
      branchId: _activeBranchOnly ? _repository.activeBranch : null));

  Future<void> _addQuestion() async {
    final question = TextEditingController();
    final accepted = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
              title: const Text('Ask a business question'),
              content: TextField(
                  controller: question,
                  maxLines: 4,
                  decoration: const InputDecoration(
                      labelText: 'Question',
                      hintText: 'What would a customer ask?',
                      border: OutlineInputBorder())),
              actions: [
                TextButton(
                    onPressed: () => Navigator.pop(context, false),
                    child: const Text('Cancel')),
                FilledButton(
                    onPressed: () =>
                        Navigator.pop(context, question.text.trim().isNotEmpty),
                    child: const Text('Generate answer'))
              ],
            ));
    if (accepted != true) return;
    if (mounted) {
      showDialog(
          context: context,
          barrierDismissible: false,
          builder: (_) => const Center(child: CircularProgressIndicator()));
    }
    try {
      final suggestion = await _repository.suggestAnswer(question.text.trim(),
          branchId: _activeBranchOnly ? _repository.activeBranch : null);
      if (!mounted) return;
      Navigator.pop(context);
      final answer = TextEditingController(
          text: suggestion['suggested_answer']?.toString() ?? '');
      final save = await showDialog<bool>(
          context: context,
          builder: (context) => AlertDialog(
                title: const Text('Review AI answer'),
                content: SizedBox(
                    width: 520,
                    child: Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(question.text,
                              style:
                                  const TextStyle(fontWeight: FontWeight.bold)),
                          const SizedBox(height: 10),
                          TextField(
                              controller: answer,
                              maxLines: 7,
                              decoration: InputDecoration(
                                  labelText: suggestion['source'] == 'ai'
                                      ? 'AI suggested answer'
                                      : 'Suggested from past answers',
                                  border: const OutlineInputBorder())),
                          const SizedBox(height: 8),
                          Text(
                              'Past answers used: ${suggestion['past_answers_used'] ?? 0}',
                              style: const TextStyle(
                                  fontSize: 12, color: Colors.grey)),
                        ])),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(context, false),
                      child: const Text('Cancel')),
                  FilledButton(
                      onPressed: () => Navigator.pop(context, true),
                      child: const Text('Save Q&A'))
                ],
              ));
      if (save == true) {
        await _repository.createQa(question.text.trim(), answer.text.trim(),
            branchId: _activeBranchOnly ? _repository.activeBranch : null);
        _reload();
      }
    } catch (error) {
      if (mounted && Navigator.canPop(context)) {
        Navigator.pop(context);
      }
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    }
  }

  Future<void> _edit(Map<String, dynamic> entry) async {
    final question = TextEditingController(text: entry['question']?.toString());
    final answer = TextEditingController(text: entry['answer']?.toString());
    final history = (entry['answer_history'] as List?) ?? const [];
    final save = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
              title: const Text('Edit answer'),
              content: SizedBox(
                  width: 540,
                  child: SingleChildScrollView(
                      child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                        TextField(
                            controller: question,
                            maxLines: 3,
                            decoration: const InputDecoration(
                                labelText: 'Question',
                                border: OutlineInputBorder())),
                        const SizedBox(height: 10),
                        TextField(
                            controller: answer,
                            maxLines: 7,
                            decoration: const InputDecoration(
                                labelText: 'Answer',
                                border: OutlineInputBorder())),
                        if (history.isNotEmpty) ...[
                          const SizedBox(height: 16),
                          const Text('Past answers',
                              style: TextStyle(fontWeight: FontWeight.bold)),
                          ...history.reversed.map((item) {
                            final value =
                                Map<String, dynamic>.from(item as Map);
                            return ListTile(
                                dense: true,
                                leading: const Icon(Icons.history),
                                title: Text(value['answer']?.toString() ?? ''),
                                subtitle:
                                    Text(value['edited_at']?.toString() ?? ''));
                          })
                        ],
                      ]))),
              actions: [
                TextButton(
                    onPressed: () => Navigator.pop(context, false),
                    child: const Text('Cancel')),
                FilledButton(
                    onPressed: () => Navigator.pop(context, true),
                    child: const Text('Save new version'))
              ],
            ));
    if (save == true) {
      await _repository.updateQa(entry['public_id'].toString(),
          question.text.trim(), answer.text.trim());
      _reload();
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: DhanodeAuthenticatedHeader(
            title: 'Business Q&A',
            showScopeFilters: true,
            onScopeChanged: _reload),
        floatingActionButton: FloatingActionButton.extended(
            onPressed: _addQuestion,
            icon: const Icon(Icons.add),
            label: const Text('Add Q&A')),
        body: Column(children: [
          Padding(
              padding: const EdgeInsets.all(12),
              child: Column(children: [
                TextField(
                    controller: _search,
                    onSubmitted: (_) => _reload(),
                    decoration: InputDecoration(
                        prefixIcon: const Icon(Icons.search),
                        hintText: 'Search questions and answers',
                        suffixIcon: IconButton(
                            onPressed: _reload,
                            icon: const Icon(Icons.arrow_forward)),
                        border: const OutlineInputBorder())),
                Row(children: [
                  FilterChip(
                      label: const Text('Business-wide'),
                      selected: !_activeBranchOnly,
                      onSelected: (_) {
                        _activeBranchOnly = false;
                        _reload();
                      }),
                  if (_repository.activeBranch != null) ...[
                    const SizedBox(width: 8),
                    FilterChip(
                        label: Text(
                            _repository.activeBranchName ?? 'Active branch'),
                        selected: _activeBranchOnly,
                        onSelected: (_) {
                          _activeBranchOnly = true;
                          _reload();
                        })
                  ]
                ]),
              ])),
          Expanded(
              child: RefreshIndicator(
                  onRefresh: () async => _reload(),
                  child: FutureBuilder<List<Map<String, dynamic>>>(
                    future: _future,
                    builder: (context, snapshot) {
                      if (snapshot.connectionState == ConnectionState.waiting) {
                        return const Center(child: CircularProgressIndicator());
                      }
                      if (snapshot.hasError) {
                        return ListView(children: [
                          const SizedBox(height: 120),
                          Center(child: Text(snapshot.error.toString()))
                        ]);
                      }
                      final entries = snapshot.data ?? [];
                      if (entries.isEmpty) {
                        return ListView(children: const [
                          SizedBox(height: 130),
                          Center(
                              child: Text(
                                  'No Q&A yet. Add the first customer question.'))
                        ]);
                      }
                      return ListView.builder(
                          padding: const EdgeInsets.fromLTRB(12, 0, 12, 90),
                          itemCount: entries.length,
                          itemBuilder: (context, index) {
                            final entry = entries[index];
                            return Column(children: [
                              Align(
                                  alignment: Alignment.centerRight,
                                  child: Container(
                                      margin: const EdgeInsets.only(
                                          left: 48, top: 8),
                                      padding: const EdgeInsets.all(12),
                                      decoration: BoxDecoration(
                                          color: const Color(0xFFE7F0FF),
                                          borderRadius:
                                              BorderRadius.circular(14)),
                                      child: Text(
                                          entry['question']?.toString() ?? '',
                                          style: const TextStyle(
                                              fontWeight: FontWeight.w700)))),
                              Align(
                                  alignment: Alignment.centerLeft,
                                  child: Container(
                                      margin: const EdgeInsets.only(
                                          right: 36, top: 6),
                                      padding: const EdgeInsets.all(12),
                                      decoration: BoxDecoration(
                                          color: Colors.white,
                                          border: Border.all(
                                              color: const Color(0xFFE2E8F0)),
                                          borderRadius:
                                              BorderRadius.circular(14)),
                                      child: Row(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            const CircleAvatar(
                                                radius: 15,
                                                child: Icon(
                                                    Icons.smart_toy_outlined,
                                                    size: 17)),
                                            const SizedBox(width: 8),
                                            Expanded(
                                                child: Column(
                                                    crossAxisAlignment:
                                                        CrossAxisAlignment
                                                            .start,
                                                    children: [
                                                  Text(entry['answer']
                                                          ?.toString() ??
                                                      'No answer saved'),
                                                  if (entry['branch_name'] !=
                                                      null)
                                                    Padding(
                                                        padding:
                                                            const EdgeInsets
                                                                .only(top: 6),
                                                        child: Text(
                                                            entry['branch_name']
                                                                .toString(),
                                                            style:
                                                                const TextStyle(
                                                                    fontSize:
                                                                        11,
                                                                    color: Colors
                                                                        .grey)))
                                                ])),
                                            IconButton(
                                                tooltip:
                                                    'Edit answer & view history',
                                                onPressed: () => _edit(entry),
                                                icon: const Icon(
                                                    Icons.edit_outlined,
                                                    size: 19)),
                                          ]))),
                            ]);
                          });
                    },
                  ))),
        ]),
      );
}
